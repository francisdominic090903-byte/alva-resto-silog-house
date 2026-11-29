<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $logs */
/** @var array<int, string> $availableActions */
/** @var string $actionFilter */
/** @var string $searchQuery */
/** @var int $page */
/** @var int $totalPages */
/** @var int $totalLogs */
?>
<div class="max-w-7xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Security &amp; Audit Trail</p>
            <h1 class="font-display text-3xl font-bold text-[#2C1A12]">System Activity Logs</h1>
        </div>
        <span class="text-sm font-semibold text-gray-600"><?= $totalLogs ?> total log(s)</span>
    </div>

    <div class="bg-white rounded-3xl p-5 border border-[#E7DEC8] shadow-sm">
        <form action="/admin/logs" method="GET" class="flex flex-col md:flex-row gap-3">
            <select name="action" aria-label="Filter by action"
                    class="px-4 py-2.5 rounded-xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                <option value="">All Actions</option>
                <?php foreach ($availableActions as $act): ?>
                    <option value="<?= e($act) ?>" <?= $actionFilter === $act ? 'selected' : '' ?>><?= e($act) ?></option>
                <?php endforeach; ?>
            </select>

            <input type="search" name="q" value="<?= e($searchQuery) ?>"
                   placeholder="Search actor email or details..."
                   aria-label="Search logs"
                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">

            <button type="submit" class="px-6 py-2.5 min-h-[44px] rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                Filter Logs
            </button>

            <?php if ($actionFilter !== '' || $searchQuery !== ''): ?>
                <a href="/admin/logs" class="px-4 py-2.5 min-h-[44px] inline-flex items-center justify-center rounded-xl border border-gray-500 text-sm font-semibold text-gray-800">
                    Reset
                </a>
            <?php endif; ?>
        </form>
    </div>

    <section class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm">
        <?php if ($logs === []): ?>
            <p class="text-sm text-gray-600 py-8 text-center">No activity logs found.</p>
        <?php else: ?>
            <div class="overflow-x-auto" tabindex="0" role="region" aria-label="System activity logs table">
                <table class="w-full text-sm">
                    <caption class="sr-only">Paginated system activity audit logs</caption>
                    <thead>
                        <tr class="text-left text-xs text-gray-600 uppercase border-b border-gray-200">
                            <th scope="col" class="py-2.5 pr-3">Timestamp</th>
                            <th scope="col" class="py-2.5 px-3">Action</th>
                            <th scope="col" class="py-2.5 px-3">Actor</th>
                            <th scope="col" class="py-2.5 px-3">Details</th>
                            <th scope="col" class="py-2.5 pl-3 text-right">IP</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td class="py-3 pr-3 whitespace-nowrap text-xs text-gray-500">
                                    <?= e(date('M j, Y g:i A', strtotime((string) $log['created_at']))) ?>
                                </td>
                                <td class="py-3 px-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-[#2C1A12] text-xs font-bold">
                                        <?= e((string) $log['action']) ?>
                                    </span>
                                </td>
                                <td class="py-3 px-3 text-xs font-medium text-[#2C1A12]">
                                    <?= e((string) ($log['actor_email'] ?? 'system')) ?>
                                </td>
                                <td class="py-3 px-3 text-xs text-gray-700 max-w-md break-words">
                                    <?= e((string) $log['details']) ?>
                                </td>
                                <td class="py-3 pl-3 text-right whitespace-nowrap text-xs text-gray-500">
                                    <?= e((string) ($log['ip_address'] ?? '-')) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <?php
                $cleanFilter = static fn (mixed $v): bool => $v !== '' && $v !== null;
                ?>
                <nav aria-label="Activity logs pagination" class="mt-6 pt-4 border-t border-gray-100 flex items-center justify-between text-xs font-semibold">
                    <span>Page <?= $page ?> of <?= $totalPages ?></span>
                    <div class="flex gap-2">
                        <?php if ($page > 1): ?>
                            <a href="/admin/logs?<?= e(http_build_query(array_filter(['action' => $actionFilter, 'q' => $searchQuery, 'page' => $page - 1], $cleanFilter))) ?>"
                               class="px-3.5 py-2 min-h-[38px] inline-flex items-center rounded-xl border border-gray-500 hover:bg-gray-100">Previous</a>
                        <?php endif; ?>
                        <?php if ($page < $totalPages): ?>
                            <a href="/admin/logs?<?= e(http_build_query(array_filter(['action' => $actionFilter, 'q' => $searchQuery, 'page' => $page + 1], $cleanFilter))) ?>"
                               class="px-3.5 py-2 min-h-[38px] inline-flex items-center rounded-xl bg-[#2C1A12] text-white hover:bg-amber-500 hover:text-black">Next</a>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>
</div>
