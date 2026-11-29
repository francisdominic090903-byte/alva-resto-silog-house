<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Core\Logger;
use Throwable;

final class OrderService
{
    private const ALLOWED_ORDER_TYPES = ['dine_in', 'pickup', 'delivery'];
    private const ALLOWED_PAYMENT_METHODS = ['cash', 'gcash', 'counter'];

    public function __construct(
        private readonly CartService $cartService = new CartService(),
        private readonly MailService $mailService = new MailService()
    ) {
    }

    /**
     * Validate cart + customer input, recompute all prices strictly from PostgreSQL,
     * persist orders + order_items atomically, log ORDER_PLACED, and email confirmation.
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     * @return array{ok: bool, error: ?string, order_code: ?string}
     */
    public function placeOrder(array $user, array $input): array
    {
        $rawCart = $this->cartService->getRawCart();
        if ($rawCart === []) {
            return ['ok' => false, 'error' => 'Your cart is empty.', 'order_code' => null];
        }

        $customerName = trim((string) ($input['customer_name'] ?? ''));
        $customerEmail = strtolower(trim((string) ($input['customer_email'] ?? '')));
        $customerPhone = trim((string) ($input['customer_phone'] ?? ''));
        $orderType = trim((string) ($input['order_type'] ?? ''));
        $deliveryAddress = trim((string) ($input['delivery_address'] ?? ''));
        $paymentMethod = trim((string) ($input['payment_method'] ?? 'cash'));
        $notes = trim((string) ($input['notes'] ?? ''));

        if (mb_strlen($customerName) < 2 || mb_strlen($customerName) > 120) {
            return ['ok' => false, 'error' => 'Please enter a valid recipient name.', 'order_code' => null];
        }

        if (!filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Please enter a valid email address.', 'order_code' => null];
        }

        if (mb_strlen($customerPhone) < 7 || mb_strlen($customerPhone) > 30) {
            return ['ok' => false, 'error' => 'Please enter a valid contact phone number.', 'order_code' => null];
        }

        if (!in_array($orderType, self::ALLOWED_ORDER_TYPES, true)) {
            return ['ok' => false, 'error' => 'Please choose Dine-in, Pickup, or Delivery.', 'order_code' => null];
        }

        if ($orderType === 'delivery' && mb_strlen($deliveryAddress) < 5) {
            return ['ok' => false, 'error' => 'Delivery address is required for delivery orders.', 'order_code' => null];
        }

        if (!in_array($paymentMethod, self::ALLOWED_PAYMENT_METHODS, true)) {
            return ['ok' => false, 'error' => 'Invalid payment method selected.', 'order_code' => null];
        }

        $pdo = Database::getConnection();
        $ids = array_keys($rawCart);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $pdo->beginTransaction();

            // Re-fetch authoritative prices and availability directly from PostgreSQL
            $itemStmt = $pdo->prepare(
                "SELECT id, name, price, is_available
                 FROM menu_items
                 WHERE id IN ({$placeholders})
                 FOR SHARE"
            );
            $itemStmt->execute($ids);
            $dbItems = [];
            foreach ($itemStmt->fetchAll() as $row) {
                $dbItems[(int) $row['id']] = $row;
            }

            $verifiedLines = [];
            $totalAmount = 0.0;

            foreach ($rawCart as $menuItemId => $quantity) {
                if (!isset($dbItems[$menuItemId])) {
                    $pdo->rollBack();
                    return ['ok' => false, 'error' => 'One of the dishes in your cart no longer exists.', 'order_code' => null];
                }

                $dbItem = $dbItems[$menuItemId];
                if (!(bool) $dbItem['is_available']) {
                    $pdo->rollBack();
                    return [
                        'ok' => false,
                        'error' => '"' . (string) $dbItem['name'] . '" is currently unavailable. Please remove it from your cart.',
                        'order_code' => null,
                    ];
                }

                $unitPrice = round((float) $dbItem['price'], 2);
                $subtotal = round($unitPrice * $quantity, 2);
                $totalAmount = round($totalAmount + $subtotal, 2);

                $verifiedLines[] = [
                    'menu_item_id' => $menuItemId,
                    'item_name' => (string) $dbItem['name'],
                    'unit_price' => $unitPrice,
                    'quantity' => $quantity,
                    'subtotal' => $subtotal,
                ];
            }

            $orderInsert = $pdo->prepare(
                'INSERT INTO orders (
                    order_code, user_id, customer_name, customer_email, customer_phone,
                    order_type, delivery_address, payment_method, notes, total_amount, status
                 ) VALUES (
                    :order_code, :user_id, :customer_name, :customer_email, :customer_phone,
                    :order_type, :delivery_address, :payment_method, :notes, :total_amount, :status
                 )
                 RETURNING id, order_code, created_at'
            );

            $orderRow = false;
            $orderCode = '';
            for ($attempt = 0; $attempt < 3; $attempt++) {
                $orderCode = $this->generateOrderCode();
                $pdo->exec('SAVEPOINT sp_order_code');
                try {
                    $orderInsert->execute([
                        ':order_code' => $orderCode,
                        ':user_id' => (int) $user['id'],
                        ':customer_name' => $customerName,
                        ':customer_email' => $customerEmail,
                        ':customer_phone' => $customerPhone,
                        ':order_type' => $orderType,
                        ':delivery_address' => $orderType === 'delivery' ? $deliveryAddress : null,
                        ':payment_method' => $paymentMethod,
                        ':notes' => $notes !== '' ? mb_substr($notes, 0, 500) : null,
                        ':total_amount' => number_format($totalAmount, 2, '.', ''),
                        ':status' => 'pending',
                    ]);
                    $orderRow = $orderInsert->fetch();
                    $pdo->exec('RELEASE SAVEPOINT sp_order_code');
                    break;
                } catch (\PDOException $e) {
                    $pdo->exec('ROLLBACK TO SAVEPOINT sp_order_code');
                    $pdo->exec('RELEASE SAVEPOINT sp_order_code');
                    if ($e->getCode() === '23505' && $attempt < 2) {
                        continue;
                    }
                    throw $e;
                }
            }

            if ($orderRow === false) {
                throw new \RuntimeException('Failed to generate unique order code.');
            }
            $orderId = (int) $orderRow['id'];

            // Multi-row batch insert for order_items (1 roundtrip inside transaction)
            $rowPlaceholders = [];
            $flatParams = [];
            foreach ($verifiedLines as $line) {
                $rowPlaceholders[] = '(?, ?, ?, ?, ?, ?)';
                $flatParams[] = $orderId;
                $flatParams[] = $line['menu_item_id'];
                $flatParams[] = $line['item_name'];
                $flatParams[] = number_format($line['unit_price'], 2, '.', '');
                $flatParams[] = $line['quantity'];
                $flatParams[] = number_format($line['subtotal'], 2, '.', '');
            }

            $lineInsert = $pdo->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, subtotal)
                 VALUES ' . implode(', ', $rowPlaceholders)
            );
            $lineInsert->execute($flatParams);

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[AlvaResto OrderService] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not place order right now. Please try again.', 'order_code' => null, 'email_sent' => false];
        }

        $this->cartService->clear();

        Logger::log(
            (int) $user['id'],
            (string) $user['email'],
            'ORDER_PLACED',
            sprintf('Order %s (%s) total %s', $orderCode, $orderType, format_php($totalAmount))
        );

        $orderPayload = [
            'id' => $orderId,
            'order_code' => $orderCode,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone,
            'order_type' => $orderType,
            'delivery_address' => $orderType === 'delivery' ? $deliveryAddress : null,
            'payment_method' => $paymentMethod,
            'notes' => $notes,
            'total_amount' => $totalAmount,
        ];
        $mailResult = $this->mailService->sendOrderConfirmation($orderPayload, $verifiedLines);
        if (!$mailResult['ok']) {
            error_log('[AlvaResto Order Confirmation Email] ' . ($mailResult['error'] ?? 'unknown'));
        }

        return ['ok' => true, 'error' => null, 'order_code' => $orderCode, 'email_sent' => $mailResult['ok']];
    }

    private function generateOrderCode(): string
    {
        $datePart = date('Ymd');
        $randPart = strtoupper(bin2hex(random_bytes(4)));
        return "ALVA-{$datePart}-{$randPart}";
    }
}
