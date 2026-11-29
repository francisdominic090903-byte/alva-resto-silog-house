<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $promotions */
/** @var array<string, mixed>|null $editPromo */

$isEditing = $editPromo !== null;
$startsVal = '';
if ($isEditing && !empty($editPromo['starts_at'])) {
    $startsVal = date('Y-m-d\TH:i', strtotime((string) $editPromo['starts_at']));
}
$endsVal = '';
if ($isEditing && !empty($editPromo['ends_at'])) {
    $endsVal = date('Y-m-d\TH:i', strtotime((string) $editPromo['ends_at']));
}
?>
<div class="max-w-6xl mx-auto space-y-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Homepage Banners</p>
        <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Promotions Management</h1>
    </div>

    <!-- Create / Edit Promo -->
    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E7DEC8] shadow-sm">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-[#2C1A12]">
                <?= $isEditing ? 'Edit Promotion #' . (int) $editPromo['id'] : 'Create New Promotion' ?>
            </h2>
            <?php if ($isEditing): ?>
                <a href="/admin/promotions" class="px-3 py-2 min-h-[36px] inline-flex items-center rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-100 underline">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form action="<?= $isEditing ? '/admin/promotions/update' : '/admin/promotions/create' ?>" method="POST" class="space-y-5">
            <?= csrf_field() ?>
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= (int) $editPromo['id'] ?>">
            <?php endif; ?>

            <div class="grid md:grid-cols-3 gap-5">
                <div class="md:col-span-1">
                    <label for="promo-title" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Title</label>
                    <input id="promo-title" type="text" name="title" required value="<?= e((string) ($editPromo['title'] ?? '')) ?>"
                           placeholder="e.g., Midnight Silog Bundle"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>

                <div>
                    <label for="promo-badge" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Badge Text</label>
                    <input id="promo-badge" type="text" name="badge_text" maxlength="60" value="<?= e((string) ($editPromo['badge_text'] ?? '')) ?>"
                           placeholder="e.g., LIMITED TIME"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>

                <div>
                    <label for="promo-discount" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Discount / Price Tag</label>
                    <input id="promo-discount" type="text" name="discount_label" maxlength="60" value="<?= e((string) ($editPromo['discount_label'] ?? '')) ?>"
                           placeholder="e.g., ONLY ₱99"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <div>
                <label for="promo-subtitle" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Subtitle / Details</label>
                <textarea id="promo-subtitle" name="subtitle" rows="2"
                          placeholder="Describe the promo offer for visitors..."
                          class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]"><?= e((string) ($editPromo['subtitle'] ?? '')) ?></textarea>
            </div>

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label for="promo-starts" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Starts At (Optional)</label>
                    <input id="promo-starts" type="datetime-local" name="starts_at" value="<?= e($startsVal) ?>"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
                <div>
                    <label for="promo-ends" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Ends At (Optional)</label>
                    <input id="promo-ends" type="datetime-local" name="ends_at" value="<?= e($endsVal) ?>"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4">
                <label class="inline-flex items-center gap-2 py-1.5 text-sm font-semibold text-[#2C1A12] cursor-pointer">
                    <input type="checkbox" name="is_active" value="1"
                           <?= !$isEditing || (bool) $editPromo['is_active'] ? 'checked' : '' ?>
                           class="w-4 h-4 rounded text-amber-500 focus:ring-[#2C1A12]">
                    Active on Homepage
                </label>

                <button type="submit"
                        class="px-7 py-3 min-h-[44px] rounded-2xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                    <?= $isEditing ? 'Update Promotion' : 'Create Promotion' ?>
                </button>
            </div>
        </form>
    </section>

    <!-- Promotions List -->
    <section class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm">
        <h2 class="text-lg font-bold text-[#2C1A12] mb-4">All Promotions (<?= count($promotions) ?>)</h2>
        <div class="divide-y divide-gray-100">
            <?php foreach ($promotions as $promo): ?>
                <?php $pid = (int) $promo['id']; ?>
                <div class="py-5 first:pt-0 last:pb-0 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h3 class="font-bold text-lg text-[#2C1A12]"><?= e((string) $promo['title']) ?></h3>
                            <?php if (!empty($promo['badge_text'])): ?>
                                <span class="px-2.5 py-0.5 rounded-full bg-zinc-900 text-amber-400 text-xs font-bold"><?= e((string) $promo['badge_text']) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($promo['discount_label'])): ?>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-400 text-black text-xs font-extrabold"><?= e((string) $promo['discount_label']) ?></span>
                            <?php endif; ?>
                        </div>
                        <p class="text-sm text-gray-600"><?= e((string) $promo['subtitle']) ?></p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <?php $pTitle = (string) $promo['title']; ?>
                        <form action="/admin/promotions/toggle" method="POST" class="inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $pid ?>">
                            <button type="submit"
                                    aria-pressed="<?= (bool) $promo['is_active'] ? 'true' : 'false' ?>"
                                    aria-label="Toggle active status for <?= e($pTitle) ?> (currently <?= (bool) $promo['is_active'] ? 'Active' : 'Inactive' ?>)"
                                    class="px-3.5 py-2 min-h-[38px] rounded-xl text-xs font-bold transition-colors <?= (bool) $promo['is_active'] ? 'bg-emerald-100 text-emerald-900 hover:bg-emerald-200' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                                <?= (bool) $promo['is_active'] ? 'Active' : 'Inactive' ?>
                            </button>
                        </form>

                        <a href="/admin/promotions?edit=<?= $pid ?>"
                           aria-label="Edit promotion <?= e($pTitle) ?>"
                           class="px-3.5 py-2 min-h-[38px] inline-flex items-center rounded-xl bg-zinc-100 border border-gray-400 hover:bg-amber-400 text-[#2C1A12] text-xs font-bold">
                            Edit
                        </a>

                        <form action="/admin/promotions/delete" method="POST" class="inline"
                              onsubmit="return confirm('Delete this promotion banner?');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $pid ?>">
                            <button type="submit"
                                    aria-label="Delete promotion <?= e($pTitle) ?>"
                                    class="px-3.5 py-2 min-h-[38px] rounded-xl bg-red-50 border border-red-300 hover:bg-red-600 hover:text-white text-red-800 text-xs font-bold transition-colors">
                                Delete
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>
