<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $orders */
/** @var array<int, array<int, array<string, mixed>>> $itemsByOrder */
/** @var array<int, string> $statuses */
/** @var string $statusFilter */
/** @var string $searchQuery */

$statusBadgeMap = [
    'pending' => 'bg-amber-100 text-amber-900 border-amber-300',
    'preparing' => 'bg-blue-100 text-blue-900 border-blue-300',
    'ready' => 'bg-emerald-100 text-emerald-900 border-emerald-300',
    'completed' => 'bg-zinc-900 text-amber-400 border-zinc-700',
    'cancelled' => 'bg-red-100 text-red-900 border-red-300',
];
?>
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Kitchen &amp; Fulfillment</p>
            <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Order Management</h1>
        </div>
        <span class="text-sm font-semibold text-gray-600"><?= count($orders) ?> order(s)</span>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white rounded-3xl p-5 border border-[#E7DEC8] shadow-sm space-y-4">
        <nav class="flex flex-wrap gap-2" aria-label="Filter orders by status">
            <?php $filterOptions = array_merge(['all'], $statuses); ?>
            <?php foreach ($filterOptions as $opt): ?>
                <?php
                $href = '/admin/orders?' . http_build_query(array_filter(['status' => $opt, 'q' => $searchQuery], static fn (string $v): bool => $v !== ''));
                $active = $statusFilter === $opt;
                ?>
                <a href="<?= e($href) ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>
                   class="px-4 py-2 min-h-[40px] inline-flex items-center rounded-full text-xs font-bold uppercase tracking-wider border transition-colors <?= $active ? 'bg-amber-400 text-black border-[#2C1A12] ring-2 ring-[#2C1A12] underline underline-offset-4' : 'bg-[#FAF5EB] text-[#2C1A12] border-amber-700 hover:bg-amber-100' ?>">
                    <?= e($opt) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <form action="/admin/orders" method="GET" class="flex flex-col sm:flex-row gap-3">
            <input type="hidden" name="status" value="<?= e($statusFilter) ?>">
            <input type="search" name="q" value="<?= e($searchQuery) ?>"
                   placeholder="Search by order code, customer name, or email..."
                   aria-label="Search orders"
                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            <button type="submit" class="px-6 py-2.5 min-h-[44px] rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                Search Orders
            </button>
        </form>
    </div>

    <!-- Orders Queue -->
    <?php if ($orders === []): ?>
        <div class="bg-white rounded-3xl p-12 border border-[#E7DEC8] text-center text-gray-500">
            No orders match the current filter.
        </div>
    <?php else: ?>
        <div class="space-y-5">
            <?php foreach ($orders as $order): ?>
                <?php
                $orderId = (int) $order['id'];
                $st = (string) $order['status'];
                $lines = $itemsByOrder[$orderId] ?? [];
                ?>
                <article class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm space-y-4">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 pb-4 border-b border-gray-100">
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 class="text-xl font-extrabold text-[#2C1A12]"><?= e((string) $order['order_code']) ?></h2>
                                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase border <?= $statusBadgeMap[$st] ?? 'bg-gray-100 text-gray-800' ?>">
                                    <?= e($st) ?>
                                </span>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-[#FAF5EB] text-[#2C1A12]">
                                    <?= e(ucwords(str_replace('_', ' ', (string) $order['order_type']))) ?>
                                </span>
                                <span class="text-xs font-semibold px-2.5 py-1 rounded-lg bg-zinc-100 text-gray-700">
                                    <?= e(strtoupper((string) $order['payment_method'])) ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-700 mt-2">
                                <strong><?= e((string) $order['customer_name']) ?></strong> •
                                <?= e((string) $order['customer_email']) ?> •
                                <?= e((string) $order['customer_phone']) ?>
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">
                                Placed: <?= e(date('M j, Y g:i A', strtotime((string) $order['created_at']))) ?>
                                <?php if (!empty($order['updated_at'])): ?>
                                    • Updated: <?= e(date('M j, Y g:i A', strtotime((string) $order['updated_at']))) ?>
                                <?php endif; ?>
                            </p>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                            <div class="text-left lg:text-right">
                                <span class="block text-xs text-gray-500 uppercase font-semibold">Total</span>
                                <span class="text-2xl font-extrabold text-amber-700"><?= e(format_php($order['total_amount'])) ?></span>
                            </div>

                            <form action="/admin/orders/status" method="POST" class="flex items-center gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="order_id" value="<?= $orderId ?>">
                                <label for="status-<?= $orderId ?>" class="sr-only">Status for order <?= e((string) $order['order_code']) ?></label>
                                <select id="status-<?= $orderId ?>" name="status"
                                        class="px-3 py-2.5 rounded-xl border border-gray-500 bg-white text-sm font-semibold focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                    <?php foreach ($statuses as $opt): ?>
                                        <option value="<?= e($opt) ?>" <?= $st === $opt ? 'selected' : '' ?>>
                                            <?= e(ucfirst($opt)) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit"
                                        aria-label="Update status and email customer for order <?= e((string) $order['order_code']) ?>"
                                        class="px-4 py-2.5 min-h-[42px] rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white text-xs font-bold transition-colors">
                                    Update &amp; Email
                                </button>
                            </form>
                        </div>
                    </div>

                    <?php if (!empty($order['delivery_address']) || !empty($order['notes'])): ?>
                        <div class="p-3.5 rounded-2xl bg-[#FAF5EB] text-xs text-[#2C1A12] space-y-1">
                            <?php if (!empty($order['delivery_address'])): ?>
                                <p><strong>Delivery Address:</strong> <?= e((string) $order['delivery_address']) ?></p>
                            <?php endif; ?>
                            <?php if (!empty($order['notes'])): ?>
                                <p><strong>Notes:</strong> <?= e((string) $order['notes']) ?></p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="grid sm:grid-cols-2 md:grid-cols-3 gap-2.5">
                        <?php foreach ($lines as $line): ?>
                            <div class="px-3.5 py-2.5 rounded-xl bg-zinc-50 border border-gray-100 flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#2C1A12]"><?= (int) $line['quantity'] ?>x <?= e((string) $line['item_name']) ?></span>
                                <span class="font-bold text-amber-700"><?= e(format_php($line['subtotal'])) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
