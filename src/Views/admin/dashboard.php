<?php

declare(strict_types=1);

/** @var array<string, mixed> $kpis */
/** @var array<int, array<string, mixed>> $mostOrdered */
/** @var array<int, array<string, mixed>> $mostSearched */
/** @var array<int, array<string, mixed>> $recentOrders */

$statusBadgeMap = [
    'pending' => 'bg-amber-100 text-amber-900',
    'preparing' => 'bg-blue-100 text-blue-900',
    'ready' => 'bg-emerald-100 text-emerald-900',
    'completed' => 'bg-zinc-900 text-amber-400',
    'cancelled' => 'bg-red-100 text-red-900',
];
?>
<div class="max-w-7xl mx-auto space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Alva Resto Analytics</p>
            <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Admin Dashboard</h1>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="/admin/menu" class="px-4 py-2.5 rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white text-xs font-bold transition-colors">
                + Manage Menu
            </a>
            <a href="/admin/orders" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-black text-xs font-bold transition-colors">
                Review Orders
            </a>
        </div>
    </div>

    <!-- KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-5">
        <div class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Registered Users</p>
            <p class="text-3xl font-extrabold text-[#2C1A12] mt-2"><?= (int) ($kpis['total_users'] ?? 0) ?></p>
            <p class="text-xs text-gray-500 mt-1"><?= (int) ($kpis['total_customers'] ?? 0) ?> customer account(s)</p>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-gray-500">Total Orders</p>
            <p class="text-3xl font-extrabold text-[#2C1A12] mt-2"><?= (int) ($kpis['total_orders'] ?? 0) ?></p>
            <p class="text-xs text-gray-500 mt-1">All recorded orders</p>
        </div>

        <div class="bg-white rounded-3xl p-6 border border-amber-300 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-700">Pending Orders</p>
            <p class="text-3xl font-extrabold text-amber-700 mt-2"><?= (int) ($kpis['pending_orders'] ?? 0) ?></p>
            <p class="text-xs text-gray-500 mt-1">Awaiting kitchen prep</p>
        </div>

        <div class="bg-black text-white rounded-3xl p-6 border border-amber-500/40 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-amber-400">Completed Revenue</p>
            <p class="text-3xl font-extrabold text-white mt-2"><?= e(format_php($kpis['completed_revenue'] ?? 0)) ?></p>
            <p class="text-xs text-gray-400 mt-1">Sum of completed orders</p>
        </div>
    </div>

    <!-- Most Ordered & Most Searched Tables -->
    <div class="grid lg:grid-cols-2 gap-8">
        <!-- Most Ordered Menu Items -->
        <section class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm min-w-0">
            <div class="flex items-center justify-between mb-5">
                <div>
                    <h2 class="text-lg font-bold text-[#2C1A12]">Most Ordered Menu Items</h2>
                    <p class="text-xs text-gray-500">Excludes cancelled orders</p>
                </div>
                <a href="/admin/menu" class="text-xs font-bold text-amber-700 hover:underline">Manage Menu &rarr;</a>
            </div>

            <?php if ($mostOrdered === []): ?>
                <p class="text-sm text-gray-500 py-8 text-center">No non-cancelled orders recorded yet.</p>
            <?php else: ?>
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Most ordered menu items">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Top 10 most ordered menu items</caption>
                        <thead>
                            <tr class="text-left text-xs text-gray-600 uppercase border-b border-gray-100">
                                <th scope="col" class="py-2 pr-3">Dish</th>
                                <th scope="col" class="py-2 px-3">Category</th>
                                <th scope="col" class="py-2 px-3 text-right">Qty</th>
                                <th scope="col" class="py-2 pl-3 text-right">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($mostOrdered as $row): ?>
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-[#2C1A12]"><?= e((string) $row['dish_name']) ?></td>
                                    <td class="py-2.5 px-3 text-xs text-gray-600"><?= e((string) $row['category']) ?></td>
                                    <td class="py-2.5 px-3 text-right font-bold"><?= (int) $row['total_qty'] ?></td>
                                    <td class="py-2.5 pl-3 text-right font-bold text-amber-700"><?= e(format_php($row['total_revenue'])) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Most Searched / Requested Keywords -->
        <section class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm min-w-0">
            <div class="mb-5">
                <h2 class="text-lg font-bold text-[#2C1A12]">Most Searched / Requested Keywords</h2>
                <p class="text-xs text-gray-500">Highlights 0-match queries as unmet customer demand</p>
            </div>

            <?php if ($mostSearched === []): ?>
                <p class="text-sm text-gray-500 py-8 text-center">No menu searches logged yet.</p>
            <?php else: ?>
                <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Most searched keywords">
                    <table class="w-full text-sm">
                        <caption class="sr-only">Top 10 most searched and requested menu keywords</caption>
                        <thead>
                            <tr class="text-left text-xs text-gray-600 uppercase border-b border-gray-100">
                                <th scope="col" class="py-2 pr-3">Keyword</th>
                                <th scope="col" class="py-2 px-3 text-right">Searches</th>
                                <th scope="col" class="py-2 px-3 text-right">Avg Matches</th>
                                <th scope="col" class="py-2 pl-3 text-right">Signal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <?php foreach ($mostSearched as $row): ?>
                                <?php $latestMatches = (int) ($row['latest_matched'] ?? 0); ?>
                                <tr>
                                    <td class="py-2.5 pr-3 font-semibold text-[#2C1A12]"><?= e((string) $row['normalized_query']) ?></td>
                                    <td class="py-2.5 px-3 text-right font-bold"><?= (int) $row['search_count'] ?></td>
                                    <td class="py-2.5 px-3 text-right text-gray-600"><?= e((string) $row['avg_matched']) ?></td>
                                    <td class="py-2.5 pl-3 text-right">
                                        <?php if ($latestMatches === 0): ?>
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-red-100 text-red-800 text-xs font-bold">
                                                Unmet Demand
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-semibold">
                                                Matched
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Recent Orders -->
    <section class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm min-w-0">
        <div class="flex items-center justify-between mb-5">
            <h2 class="text-lg font-bold text-[#2C1A12]">Recent 10 Orders</h2>
            <a href="/admin/orders" class="text-xs font-bold text-amber-700 hover:underline">Manage All Orders &rarr;</a>
        </div>

        <?php if ($recentOrders === []): ?>
            <p class="text-sm text-gray-500 py-8 text-center">No orders placed yet.</p>
        <?php else: ?>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Recent 10 orders">
                <table class="w-full text-sm">
                    <caption class="sr-only">Recent 10 customer orders</caption>
                    <thead>
                        <tr class="text-left text-xs text-gray-600 uppercase border-b border-gray-100">
                            <th scope="col" class="py-2.5 pr-3">Order Code</th>
                            <th scope="col" class="py-2.5 px-3">Customer</th>
                            <th scope="col" class="py-2.5 px-3">Type</th>
                            <th scope="col" class="py-2.5 px-3">Status</th>
                            <th scope="col" class="py-2.5 px-3 text-right">Total</th>
                            <th scope="col" class="py-2.5 pl-3 text-right">Placed</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($recentOrders as $order): ?>
                            <?php $st = (string) $order['status']; ?>
                            <tr>
                                <td class="py-3 pr-3 font-bold text-[#2C1A12]">
                                    <a href="/admin/orders?q=<?= urlencode((string) $order['order_code']) ?>" class="hover:text-amber-700 underline underline-offset-2">
                                        <?= e((string) $order['order_code']) ?>
                                    </a>
                                </td>
                                <td class="py-3 px-3"><?= e((string) $order['customer_name']) ?></td>
                                <td class="py-3 px-3 text-xs text-gray-600"><?= e(ucwords(str_replace('_', ' ', (string) $order['order_type']))) ?></td>
                                <td class="py-3 px-3">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase <?= $statusBadgeMap[$st] ?? 'bg-gray-100 text-gray-800' ?>">
                                        <?= e($st) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-right font-bold"><?= e(format_php($order['total_amount'])) ?></td>
                                <td class="py-3 pl-3 text-right text-xs text-gray-500">
                                    <?= e(date('M j, g:i A', strtotime((string) $order['created_at']))) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
