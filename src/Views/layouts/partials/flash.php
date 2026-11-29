<?php

declare(strict_types=1);

$flashes = get_flashes();
if ($flashes === []) {
    return;
}
?>
<div class="max-w-screen-xl mx-auto px-4 sm:px-6 pt-4 space-y-3">
    <?php foreach ($flashes as $flash): ?>
        <?php
        $type = $flash['type'] ?? 'info';
        $isError = $type === 'error';
        $isSuccess = $type === 'success';
        $styles = $isError
            ? 'bg-red-50 border-red-400 text-red-900'
            : ($isSuccess ? 'bg-emerald-50 border-emerald-400 text-emerald-900' : 'bg-amber-50 border-amber-500 text-[#2C1A12]');
        ?>
        <div data-flash-item
             role="<?= $isError ? 'alert' : 'status' ?>"
             aria-atomic="true"
             class="flex items-center justify-between gap-4 px-4 py-3 rounded-2xl border shadow-sm <?= $styles ?>">
            <div class="flex items-center gap-3 text-sm font-medium">
                <?php if ($isError): ?>
                    <svg class="w-5 h-5 shrink-0 text-red-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 8v4m0 4h.01"/>
                    </svg>
                <?php elseif ($isSuccess): ?>
                    <svg class="w-5 h-5 shrink-0 text-emerald-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4"/>
                    </svg>
                <?php else: ?>
                    <svg class="w-5 h-5 shrink-0 text-amber-800" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="10"/><path stroke-linecap="round" d="M12 16v-4m0-4h.01"/>
                    </svg>
                <?php endif; ?>
                <span><?= e($flash['message'] ?? '') ?></span>
            </div>
            <button type="button"
                    data-dismiss-flash
                    aria-label="Dismiss notification"
                    class="min-w-[44px] min-h-[44px] inline-flex items-center justify-center rounded-xl hover:bg-black/5 transition-colors shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>
    <?php endforeach; ?>
</div>
