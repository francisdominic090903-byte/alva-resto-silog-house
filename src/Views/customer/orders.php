<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $orders */
/** @var array<int, array<int, array<string, mixed>>> $itemsByOrder */

$statusBadgeMap = [
    'pending' => 'bg-amber-100 text-amber-900 border-amber-300',
    'preparing' => 'bg-blue-100 text-blue-900 border-blue-300',
    'ready' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
    'completed' => 'bg-zinc-900 text-amber-400 border-zinc-700',
    'cancelled' => 'bg-red-100 text-red-900 border-red-300',
];
?>
<section class="py-12 bg-[#2C1A12] text-white border-b border-amber-500/30">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-amber-400 text-xs font-bold uppercase tracking-widest mb-1">Live Order Tracking</p>
            <h1 class="font-display text-3xl sm:text-4xl font-bold">My Orders</h1>
        </div>
        <a href="/menu" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-black text-sm font-bold transition-colors self-start sm:self-auto">
            Order Again
        </a>
    </div>
</section>

<section class="py-12 px-4 sm:px-6 max-w-screen-xl mx-auto">
    <?php if ($orders === []): ?>
        <div class="bg-white rounded-3xl p-12 border border-[#E7DEC8] shadow-sm text-center max-w-xl mx-auto">
            <h2 class="font-display text-2xl font-bold text-[#2C1A12] mb-2">No orders placed yet</h2>
            <p class="text-gray-600 text-sm mb-6">When you place your first order from Alva Resto Silog House, you can track its live status right here.</p>
            <a href="/menu" class="inline-flex items-center px-7 py-3.5 rounded-2xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                Explore Menu
            </a>
        </div>
    <?php else: ?>
        <div class="space-y-6">
            <?php foreach ($orders as $order): ?>
                <?php
                $orderId = (int) $order['id'];
                $status = (string) $order['status'];
                $badgeClasses = $statusBadgeMap[$status] ?? 'bg-gray-100 text-gray-800 border-gray-300';
                $lines = $itemsByOrder[$orderId] ?? [];
                ?>
                <article class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E7DEC8] shadow-sm">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 pb-5 mb-5 border-b border-gray-100">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 class="text-xl font-extrabold text-[#2C1A12]"><?= e((string) $order['order_code']) ?></h2>
                                <span class="px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider border <?= $badgeClasses ?>">
                                    <?= e($status) ?>
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 mt-1">
                                Placed <?= e(date('M j, Y g:i A', strtotime((string) $order['created_at']))) ?>
                                • <?= e(ucwords(str_replace('_', ' ', (string) $order['order_type']))) ?>
                                • Payment: <?= e(strtoupper((string) $order['payment_method'])) ?>
                            </p>
                        </div>

                        <div class="flex items-center gap-4">
                            <div class="text-left md:text-right">
                                <span class="block text-xs text-gray-500 uppercase font-semibold">Total</span>
                                <span class="text-xl font-extrabold text-amber-700"><?= e(format_php($order['total_amount'])) ?></span>
                            </div>

                            <?php if ($status === 'pending'): ?>
                                <form action="/orders/cancel" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                    <button type="submit"
                                            aria-label="Cancel order <?= e((string) $order['order_code']) ?>"
                                            class="px-4 py-2.5 min-h-[44px] rounded-xl border border-red-400 bg-red-50 hover:bg-red-600 hover:text-white text-red-800 text-xs font-bold transition-colors">
                                        Cancel Order
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($order['delivery_address']) || !empty($order['notes'])): ?>
                        <div class="mb-4 p-4 rounded-2xl bg-[#FAF5EB] text-xs text-[#2C1A12] space-y-1">
                            <?php if (!empty($order['delivery_address'])): ?>
                                <p><strong>Delivery Address:</strong> <?= e((string) $order['delivery_address']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($order['notes'])): ?>
                                <p><strong>Notes:</strong> <?= e((string) $order['notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Items for order <?= e((string) $order['order_code']) ?>">
                        <table class="w-full text-sm">
                            <caption class="sr-only">Order items for <?= e((string) $order['order_code']) ?></caption>
                            <thead>
                                <tr class="text-left text-xs text-gray-600 uppercase border-b border-gray-100">
                                    <th scope="col" class="py-2 pr-4">Dish</th>
                                    <th scope="col" class="py-2 px-3 text-center">Qty</th>
                                    <th scope="col" class="py-2 px-3 text-right">Unit Price</th>
                                    <th scope="col" class="py-2 pl-3 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50">
                                <?php foreach ($lines as $line): ?>
                                    <tr>
                                        <td class="py-2.5 pr-4 font-medium text-[#2C1A12]"><?= e((string) $line['item_name']) ?></td>
                                        <td class="py-2.5 px-3 text-center"><?= (int) $line['quantity'] ?></td>
                                        <td class="py-2.5 px-3 text-right text-gray-600"><?= e(format_php($line['unit_price'])) ?></td>
                                        <td class="py-2.5 pl-3 text-right font-bold text-[#2C1A12]"><?= e(format_php($line['subtotal'])) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
