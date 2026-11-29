<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\Logger;
use App\Core\View;
use App\Services\OrderService;

final class OrderController
{
    public function __construct(
        private readonly OrderService $orderService = new OrderService()
    ) {
    }

    public function checkout(): void
    {
        Csrf::requireValid();
        Auth::requireAuth();

        $user = Auth::user();
        if ($user === null) {
            redirect('/login');
        }

        $_SESSION['_old'] = [
            'customer_name' => trim((string) ($_POST['customer_name'] ?? '')),
            'customer_email' => trim((string) ($_POST['customer_email'] ?? '')),
            'customer_phone' => trim((string) ($_POST['customer_phone'] ?? '')),
            'order_type' => trim((string) ($_POST['order_type'] ?? 'pickup')),
            'delivery_address' => trim((string) ($_POST['delivery_address'] ?? '')),
            'payment_method' => trim((string) ($_POST['payment_method'] ?? 'cash')),
            'notes' => trim((string) ($_POST['notes'] ?? '')),
        ];

        $result = $this->orderService->placeOrder($user, $_POST);

        if (!$result['ok']) {
            flash('error', (string) ($result['error'] ?? 'Could not place order.'));
            redirect('/cart');
        }

        unset($_SESSION['_old']);
        $emailNote = !empty($result['email_sent']) ? ' Confirmation email sent.' : '';
        flash('success', 'Order ' . (string) $result['order_code'] . ' placed!' . $emailNote);
        redirect('/orders');
    }

    public function index(): void
    {
        Auth::requireAuth();
        $userId = Auth::id();

        $pdo = Database::getConnection();
        $orderStmt = $pdo->prepare(
            'SELECT id, order_code, customer_name, customer_email, customer_phone,
                    order_type, delivery_address, payment_method, notes, total_amount, status, created_at, updated_at
             FROM orders
             WHERE user_id = :user_id
             ORDER BY created_at DESC, id DESC
             LIMIT 50'
        );
        $orderStmt->execute([':user_id' => $userId]);
        $orders = $orderStmt->fetchAll();

        $itemsByOrder = [];
        if ($orders !== []) {
            $orderIds = array_map(static fn (array $o): int => (int) $o['id'], $orders);
            $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
            $itemsStmt = $pdo->prepare(
                "SELECT order_id, item_name, unit_price, quantity, subtotal
                 FROM order_items
                 WHERE order_id IN ({$placeholders})
                 ORDER BY id ASC"
            );
            $itemsStmt->execute($orderIds);
            foreach ($itemsStmt->fetchAll() as $row) {
                $oid = (int) $row['order_id'];
                $itemsByOrder[$oid][] = $row;
            }
        }

        View::render('customer/orders', [
            'title' => 'My Orders',
            'description' => 'Track your Alva Resto Silog House orders and cancel pending orders.',
            'orders' => $orders,
            'itemsByOrder' => $itemsByOrder,
        ], 'layouts/main');
    }

    public function cancel(): void
    {
        Csrf::requireValid();
        Auth::requireAuth();

        $user = Auth::user();
        $orderId = (int) ($_POST['order_id'] ?? 0);

        if ($user === null || $orderId <= 0) {
            flash('error', 'Invalid order specified.');
            redirect('/orders');
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "UPDATE orders
             SET status = 'cancelled', updated_at = NOW()
             WHERE id = :id
               AND user_id = :user_id
               AND status = 'pending'
             RETURNING order_code"
        );
        $stmt->execute([
            ':id' => $orderId,
            ':user_id' => (int) $user['id'],
        ]);

        $cancelledCode = $stmt->fetchColumn();
        if (!is_string($cancelledCode) || $cancelledCode === '') {
            flash('error', 'Order could not be cancelled (it may already be preparing or does not belong to you).');
            redirect('/orders');
        }

        Logger::log(
            (int) $user['id'],
            (string) $user['email'],
            'ORDER_CANCELLED',
            "Customer cancelled pending order {$cancelledCode}"
        );

        flash('info', "Order {$cancelledCode} has been cancelled.");
        redirect('/orders');
    }
}
