<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Csrf;
use App\Core\View;
use App\Services\CartService;

final class CartController
{
    public function __construct(
        private readonly CartService $cartService = new CartService()
    ) {
    }

    public function index(): void
    {
        $cart = $this->cartService->getDetailedCart();
        $user = Auth::user();

        View::render('customer/cart', [
            'title' => 'Your Cart & Checkout',
            'description' => 'Review your Alva Resto Silog House order and place dine-in, pickup, or delivery checkout.',
            'cart' => $cart,
            'user' => $user,
        ], 'layouts/main');
    }

    public function add(): void
    {
        Csrf::requireValid();

        $menuItemId = (int) ($_POST['menu_item_id'] ?? 0);
        $quantity = max(1, min(20, (int) ($_POST['quantity'] ?? 1)));

        $result = $this->cartService->add($menuItemId, $quantity);
        $wantsJson = str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json');

        if ($wantsJson) {
            http_response_code($result['ok'] ? 200 : 422);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate, private');
            echo json_encode([
                'ok' => $result['ok'],
                'type' => $result['ok'] ? 'success' : 'error',
                'message' => $result['message'],
                'title' => $result['ok'] ? 'Added to Cart' : 'Notice',
                'detail' => $result['ok']
                    ? sprintf('Your cart now has %d %s.', cart_item_count(), cart_item_count() === 1 ? 'item' : 'items')
                    : '',
                'item_name' => $result['item_name'] ?? null,
                'quantity_added' => $result['ok'] ? $quantity : 0,
                'cart_count' => cart_item_count(),
                'cart_url' => '/cart',
            ], JSON_UNESCAPED_SLASHES);
            return;
        }

        $action = $result['ok'] ? ['label' => 'View Cart', 'href' => '/cart'] : null;
        flash($result['ok'] ? 'success' : 'error', $result['message'], $action);
        redirect_back_local('/menu');
    }

    public function update(): void
    {
        Csrf::requireValid();

        $menuItemId = (int) ($_POST['menu_item_id'] ?? 0);
        $quantity = (int) ($_POST['quantity'] ?? 1);

        if ($menuItemId > 0) {
            $this->cartService->update($menuItemId, $quantity);
            flash('success', $quantity <= 0 ? 'Item removed from cart.' : 'Cart quantity updated.');
        }

        redirect('/cart');
    }

    public function remove(): void
    {
        Csrf::requireValid();

        $menuItemId = (int) ($_POST['menu_item_id'] ?? 0);
        if ($menuItemId > 0) {
            $this->cartService->remove($menuItemId);
            flash('success', 'Item removed from cart.');
        }

        redirect('/cart');
    }

    public function clear(): void
    {
        Csrf::requireValid();

        $this->cartService->clear();
        flash('info', 'Your cart has been cleared.');
        redirect('/cart');
    }
}
