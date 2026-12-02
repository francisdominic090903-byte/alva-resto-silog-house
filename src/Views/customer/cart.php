<?php

declare(strict_types=1);

/** @var array{items: array<int, array<string, mixed>>, total_amount: float, total_count: int, has_unavailable: bool} $cart */
/** @var array<string, mixed>|null $user */

$items = $cart['items'];
$totalAmount = (float) $cart['total_amount'];
$hasUnavailable = (bool) $cart['has_unavailable'];

$defaultName = old('customer_name', (string) ($user['fullname'] ?? ''));
$defaultEmail = old('customer_email', (string) ($user['email'] ?? ''));
$defaultPhone = old('customer_phone', (string) ($user['phone'] ?? ''));
$defaultAddress = old('delivery_address', (string) ($user['address'] ?? ''));
$defaultOrderType = old('order_type', 'pickup');
$defaultPayment = old('payment_method', 'cash');
$defaultNotes = old('notes', '');
?>
<section class="py-12 bg-[#2C1A12] text-white border-b border-amber-500/30">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-amber-400 text-xs font-bold uppercase tracking-widest mb-1">Open Daily • 8:00 AM – 10:00 PM</p>
            <h1 class="font-display text-3xl sm:text-4xl font-bold">Your Cart &amp; Checkout</h1>
        </div>
        <a href="/menu" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-black text-sm font-bold transition-colors self-start sm:self-auto">
            + Add More Dishes
        </a>
    </div>
</section>

<section class="py-12 px-4 sm:px-6 max-w-screen-xl mx-auto">
    <?php if ($items === []): ?>
        <div class="bg-white rounded-3xl p-12 border border-[#E7DEC8] shadow-sm text-center max-w-xl mx-auto">
            <div class="w-16 h-16 mx-auto mb-4 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center">
                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 5h12"/>
                </svg>
            </div>
            <h2 class="font-display text-2xl font-bold text-[#2C1A12] mb-2">Your cart is empty</h2>
            <p class="text-gray-600 text-sm mb-6">Browse our Silog meals, sizzling Sisig, Pares, Batchoy, Kare-Kare, and 99ers Combos to get started.</p>
            <a href="/menu" class="inline-flex items-center px-7 py-3.5 rounded-2xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                Browse Menu
            </a>
        </div>
    <?php else: ?>
        <div class="grid lg:grid-cols-12 gap-8 items-start">
            <!-- Cart Items -->
            <div class="lg:col-span-7 space-y-4">
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E7DEC8] shadow-sm">
                    <div class="flex items-center justify-between gap-4 pb-5 mb-5 border-b border-gray-100">
                        <h2 class="text-xl font-bold text-[#2C1A12]">Selected Dishes (<?= count($items) ?>)</h2>
                        <form action="/cart/clear" method="POST">
                            <?= csrf_field() ?>
                            <button type="submit" class="px-3 py-2 min-h-[36px] rounded-lg text-xs font-semibold text-red-700 hover:bg-red-50 hover:text-red-900 underline underline-offset-2">
                                Clear Cart
                            </button>
                        </form>
                    </div>

                    <div class="divide-y divide-gray-100">
                        <?php foreach ($items as $item): ?>
                            <div class="py-5 first:pt-0 last:pb-0 flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
                                <div class="flex items-center gap-4 min-w-0">
                                    <img src="<?= e((string) $item['image_url']) ?>"
                                         alt=""
                                         width="80"
                                         height="80"
                                         loading="lazy"
                                         decoding="async"
                                         class="w-20 h-20 rounded-2xl object-cover shrink-0 border border-[#E7DEC8]">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-amber-800"><?= e((string) $item['category']) ?></p>
                                        <h3 class="font-bold text-[#2C1A12] truncate"><?= e((string) $item['name']) ?></h3>
                                        <p class="text-sm text-gray-700"><?= e(format_php($item['unit_price'])) ?> each</p>
                                        <?php if (!(bool) $item['is_available']): ?>
                                            <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full bg-red-100 text-red-900 text-xs font-bold">
                                                Currently Unavailable — Please remove
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                                    <form action="/cart/update" method="POST" class="flex items-center gap-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="menu_item_id" value="<?= (int) $item['id'] ?>">
                                        <label for="cart-qty-<?= (int) $item['id'] ?>" class="sr-only">Quantity for <?= e((string) $item['name']) ?></label>
                                        <input id="cart-qty-<?= (int) $item['id'] ?>"
                                               type="number"
                                               name="quantity"
                                               min="1"
                                               max="50"
                                               value="<?= (int) $item['quantity'] ?>"
                                               class="w-16 px-2.5 py-2 min-h-[40px] rounded-xl border border-gray-500 text-center text-sm font-semibold focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                        <button type="submit"
                                                aria-label="Update quantity for <?= e((string) $item['name']) ?>"
                                                class="px-3 py-2 min-h-[40px] rounded-xl bg-zinc-100 border border-gray-500 hover:bg-amber-400 text-[#2C1A12] text-xs font-bold transition-colors">
                                            Update
                                        </button>
                                    </form>

                                    <div class="text-right min-w-[78px]">
                                        <div class="font-bold text-[#2C1A12]"><?= e(format_php($item['subtotal'])) ?></div>
                                    </div>

                                    <form action="/cart/remove" method="POST">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="menu_item_id" value="<?= (int) $item['id'] ?>">
                                        <button type="submit"
                                                aria-label="Remove <?= e((string) $item['name']) ?> from cart"
                                                class="p-2 min-w-[40px] min-h-[40px] rounded-xl text-red-600 hover:bg-red-50 transition-colors">
                                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-6 pt-5 border-t border-gray-200 flex items-center justify-between">
                        <span class="text-base font-semibold text-gray-600">Server-Verified Total</span>
                        <span class="text-2xl font-extrabold text-[#2C1A12]"><?= e(format_php($totalAmount)) ?></span>
                    </div>
                </div>
            </div>

            <!-- Checkout Form -->
            <div class="lg:col-span-5">
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E7DEC8] shadow-sm">
                    <h2 class="text-xl font-bold text-[#2C1A12] mb-2">Checkout Details</h2>
                    <p class="text-xs text-gray-500 mb-6">Prices and availability are verified directly against our live database upon submission.</p>

                    <?php if ($user === null): ?>
                        <div class="p-5 rounded-2xl bg-[#FAF5EB] border border-[#E7DEC8] text-center space-y-4">
                            <p class="text-sm font-medium text-[#2C1A12]">
                                Please log in or create an account to submit your order and receive email confirmations.
                            </p>
                            <div class="flex flex-col sm:flex-row gap-3 justify-center">
                                <a href="/login" class="px-6 py-3 rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                                    Log In
                                </a>
                                <a href="/register" class="px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-black font-bold text-sm transition-colors">
                                    Create Account
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <form action="/checkout" method="POST" class="space-y-4">
                            <?= csrf_field() ?>

                            <div>
                                <label for="co-name" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Full Name</label>
                                <input id="co-name" type="text" name="customer_name" required autocomplete="name" value="<?= e($defaultName) ?>"
                                       class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                            </div>

                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="co-email" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Email</label>
                                    <input id="co-email" type="email" name="customer_email" required autocomplete="email" value="<?= e($defaultEmail) ?>"
                                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                </div>
                                <div>
                                    <label for="co-phone" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Phone Number</label>
                                    <input id="co-phone" type="tel" name="customer_phone" required autocomplete="tel" value="<?= e($defaultPhone) ?>" placeholder="0997 612 3892"
                                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                </div>
                            </div>

                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="co-order-type" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Order Type</label>
                                    <select id="co-order-type" name="order_type" required
                                            class="w-full px-4 py-3 rounded-2xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                        <option value="pickup" <?= $defaultOrderType === 'pickup' ? 'selected' : '' ?>>Pickup</option>
                                        <option value="dine_in" <?= $defaultOrderType === 'dine_in' ? 'selected' : '' ?>>Dine-in</option>
                                        <option value="delivery" <?= $defaultOrderType === 'delivery' ? 'selected' : '' ?>>Delivery</option>
                                    </select>
                                </div>

                                <div>
                                    <label for="co-payment" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Payment Method</label>
                                    <select id="co-payment" name="payment_method" required
                                            class="w-full px-4 py-3 rounded-2xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                        <option value="cash" <?= $defaultPayment === 'cash' ? 'selected' : '' ?>>Cash (COD / Pickup)</option>
                                        <option value="gcash" <?= $defaultPayment === 'gcash' ? 'selected' : '' ?>>GCash</option>
                                        <option value="counter" <?= $defaultPayment === 'counter' ? 'selected' : '' ?>>Pay at Counter</option>
                                    </select>
                                </div>
                            </div>

                            <div id="delivery-address-wrap">
                                <label for="co-address" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">
                                    Delivery Address <span id="delivery-req-badge" class="text-xs font-normal text-gray-600">(Required for Delivery)</span>
                                </label>
                                <input id="co-address" type="text" name="delivery_address" autocomplete="street-address" value="<?= e($defaultAddress) ?>"
                                       placeholder="Street, Barangay, San Jose, Antique"
                                       class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                            </div>

                            <div>
                                <label for="co-notes" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Order Notes (Optional)</label>
                                <textarea id="co-notes" name="notes" rows="2" placeholder="Extra garlic, less chili, table request..."
                                          class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]"><?= e($defaultNotes) ?></textarea>
                            </div>

                            <?php if ($hasUnavailable): ?>
                                <p id="checkout-unavailable-note" role="alert" class="text-xs font-semibold text-red-700">
                                    Remove unavailable dishes from your cart before placing your order.
                                </p>
                            <?php endif; ?>

                            <button type="submit"
                                    <?= $hasUnavailable ? 'disabled aria-describedby="checkout-unavailable-note"' : '' ?>
                                    class="w-full py-4 px-6 min-h-[48px] rounded-2xl font-bold text-base transition-colors <?= $hasUnavailable ? 'bg-gray-300 text-gray-700 cursor-not-allowed' : 'bg-amber-400 hover:bg-amber-300 text-black' ?>">
                                Place Order (<?= e(format_php($totalAmount)) ?>)
                            </button>
                        </form>

                        <script>
                            document.addEventListener('DOMContentLoaded', () => {
                                const typeSelect = document.getElementById('co-order-type');
                                const addrInput = document.getElementById('co-address');
                                const syncReq = () => {
                                    if (typeSelect && addrInput) {
                                        addrInput.required = typeSelect.value === 'delivery';
                                    }
                                };
                                syncReq();
                                typeSelect?.addEventListener('change', syncReq);
                            });
                        </script>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>
</section>
