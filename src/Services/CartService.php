<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;

final class CartService
{
    private const SESSION_KEY = 'cart';

    /**
     * @return array<int, int>
     */
    public function getRawCart(): array
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            return [];
        }

        $cart = $_SESSION[self::SESSION_KEY] ?? [];
        if (!is_array($cart)) {
            return [];
        }

        $clean = [];
        foreach ($cart as $id => $qty) {
            $itemId = (int) $id;
            $itemQty = (int) $qty;
            if ($itemId > 0 && $itemQty > 0) {
                $clean[$itemId] = min(50, $itemQty);
            }
        }

        return $clean;
    }

    /**
     * @return array{ok: bool, message: string, item_name?: string}
     */
    public function add(int $menuItemId, int $quantity): array
    {
        if ($menuItemId <= 0 || $quantity <= 0) {
            return ['ok' => false, 'message' => 'Invalid item or quantity.'];
        }

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT id, name, is_available FROM menu_items WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $menuItemId]);
        $item = $stmt->fetch();

        if ($item === false || !(bool) $item['is_available']) {
            return ['ok' => false, 'message' => 'That dish is currently unavailable.'];
        }

        $cart = $this->getRawCart();
        $currentQty = $cart[$menuItemId] ?? 0;
        $addedQty = min(20, $quantity);
        $cart[$menuItemId] = min(50, $currentQty + $addedQty);
        $_SESSION[self::SESSION_KEY] = $cart;

        $itemName = (string) $item['name'];
        $qtyPrefix = $addedQty > 1 ? $addedQty . '× ' : '';

        return [
            'ok' => true,
            'message' => 'Added ' . $qtyPrefix . $itemName . ' to cart',
            'item_name' => $itemName,
        ];
    }

    public function update(int $menuItemId, int $quantity): void
    {
        $cart = $this->getRawCart();
        if (!isset($cart[$menuItemId])) {
            return;
        }
        if ($quantity <= 0) {
            unset($cart[$menuItemId]);
        } else {
            $cart[$menuItemId] = min(50, $quantity);
        }
        $_SESSION[self::SESSION_KEY] = $cart;
    }

    public function remove(int $menuItemId): void
    {
        $cart = $this->getRawCart();
        unset($cart[$menuItemId]);
        $_SESSION[self::SESSION_KEY] = $cart;
    }

    public function clear(): void
    {
        unset($_SESSION[self::SESSION_KEY]);
    }

    /**
     * Hydrate cart items strictly from live PostgreSQL menu_items prices.
     *
     * @return array{items: array<int, array<string, mixed>>, total_amount: float, total_count: int, has_unavailable: bool}
     */
    public function getDetailedCart(): array
    {
        $raw = $this->getRawCart();
        if ($raw === []) {
            return [
                'items' => [],
                'total_amount' => 0.0,
                'total_count' => 0,
                'has_unavailable' => false,
            ];
        }

        $ids = array_keys($raw);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT id, name, category, price, image_url, is_available
             FROM menu_items
             WHERE id IN ({$placeholders})
             ORDER BY name ASC"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        $detailed = [];
        $totalAmount = 0.0;
        $totalCount = 0;
        $hasUnavailable = false;
        $foundIds = [];

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $foundIds[] = $id;
            $qty = $raw[$id] ?? 1;
            $unitPrice = (float) $row['price'];
            $subtotal = round($unitPrice * $qty, 2);
            $available = (bool) $row['is_available'];

            if (!$available) {
                $hasUnavailable = true;
            } else {
                $totalAmount += $subtotal;
                $totalCount += $qty;
            }

            $detailed[] = [
                'id' => $id,
                'name' => (string) $row['name'],
                'category' => (string) $row['category'],
                'image_url' => (string) $row['image_url'],
                'unit_price' => $unitPrice,
                'quantity' => $qty,
                'subtotal' => $subtotal,
                'is_available' => $available,
            ];
        }

        // Prune deleted menu items from session cart cleanly
        $missingIds = array_diff($ids, $foundIds);
        if ($missingIds !== []) {
            foreach ($missingIds as $missingId) {
                unset($raw[$missingId]);
            }
            $_SESSION[self::SESSION_KEY] = $raw;
        }

        return [
            'items' => $detailed,
            'total_amount' => round($totalAmount, 2),
            'total_count' => $totalCount,
            'has_unavailable' => $hasUnavailable,
        ];
    }
}
