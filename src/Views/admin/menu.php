<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $items */
/** @var array<string, mixed>|null $editItem */
/** @var array<int, string> $categories */
/** @var array<int, string> $localImages */
/** @var string $categoryFilter */
/** @var string $searchQuery */

$isEditing = $editItem !== null;
$currentImg = (string) ($editItem['image_url'] ?? ($localImages[0] ?? '/assets/menu/tapsilog.webp'));
$isLocalImg = str_starts_with($currentImg, '/assets/menu/');
?>
<div class="max-w-7xl mx-auto space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <p class="text-xs font-bold uppercase tracking-widest text-amber-700">Catalog CRUD</p>
            <h1 class="font-display text-3xl font-bold text-[#2C1A12]">Menu Management</h1>
        </div>
        <span class="text-sm font-semibold text-gray-600"><?= count($items) ?> dish(es) shown</span>
    </div>

    <!-- Create / Edit Dish Form -->
    <section class="bg-white rounded-3xl p-6 sm:p-8 border border-[#E7DEC8] shadow-sm">
        <div class="flex items-center justify-between mb-6">
            <h2 class="text-xl font-bold text-[#2C1A12]">
                <?= $isEditing ? 'Edit Dish #' . (int) $editItem['id'] . ': ' . e((string) $editItem['name']) : 'Add New Menu Item' ?>
            </h2>
            <?php if ($isEditing): ?>
                <a href="/admin/menu" class="px-3 py-2 min-h-[36px] inline-flex items-center rounded-lg text-xs font-bold text-gray-700 hover:bg-gray-100 underline">Cancel Edit</a>
            <?php endif; ?>
        </div>

        <form action="<?= $isEditing ? '/admin/menu/update' : '/admin/menu/create' ?>" method="POST" class="space-y-5">
            <?= csrf_field() ?>
            <?php if ($isEditing): ?>
                <input type="hidden" name="id" value="<?= (int) $editItem['id'] ?>">
            <?php endif; ?>

            <div class="grid md:grid-cols-3 gap-5">
                <div>
                    <label for="menu-name" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Dish Name</label>
                    <input id="menu-name" type="text" name="name" required autocomplete="off" value="<?= e((string) ($editItem['name'] ?? '')) ?>"
                           placeholder="e.g., Pork Sisig Silog"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>

                <div>
                    <label for="menu-category" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Category</label>
                    <select id="menu-category" name="category" required
                            class="w-full px-4 py-3 rounded-2xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= e($cat) ?>" <?= ($editItem['category'] ?? '') === $cat ? 'selected' : '' ?>>
                                <?= e($cat) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="menu-price" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Price (PHP)</label>
                    <input id="menu-price" type="number" name="price" step="0.01" min="0" required
                           value="<?= e(isset($editItem['price']) ? number_format((float) $editItem['price'], 2, '.', '') : '') ?>"
                           placeholder="75.00"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label for="menu-local-image" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">
                        Pick Optimized Asset (Vercel-safe)
                    </label>
                    <select id="menu-local-image" name="local_image"
                            class="w-full px-4 py-3 rounded-2xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                        <?php foreach ($localImages as $imgPath): ?>
                            <option value="<?= e($imgPath) ?>" <?= $currentImg === $imgPath ? 'selected' : '' ?>>
                                <?= e(basename($imgPath)) ?> (<?= e($imgPath) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="menu-custom-url" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">
                        Or External HTTPS Image URL (Optional)
                    </label>
                    <input id="menu-custom-url" type="url" name="image_url"
                           value="<?= $isLocalImg ? '' : e($currentImg) ?>"
                           placeholder="https://example.com/dish.webp"
                           class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                </div>
            </div>

            <div>
                <label for="menu-desc" class="block text-sm font-semibold text-[#2C1A12] mb-1.5">Description</label>
                <textarea id="menu-desc" name="description" rows="2"
                          placeholder="Short description of ingredients, sides, or serving size..."
                          class="w-full px-4 py-3 rounded-2xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]"><?= e((string) ($editItem['description'] ?? '')) ?></textarea>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-2">
                <div class="flex flex-wrap items-center gap-6">
                    <label class="inline-flex items-center gap-2 py-1.5 text-sm font-semibold text-[#2C1A12] cursor-pointer">
                        <input type="checkbox" name="is_available" value="1"
                               <?= !$isEditing || (bool) $editItem['is_available'] ? 'checked' : '' ?>
                               class="w-4 h-4 rounded text-amber-500 focus:ring-[#2C1A12]">
                        Available for Ordering
                    </label>
                    <label class="inline-flex items-center gap-2 py-1.5 text-sm font-semibold text-[#2C1A12] cursor-pointer">
                        <input type="checkbox" name="is_featured" value="1"
                               <?= $isEditing && (bool) $editItem['is_featured'] ? 'checked' : '' ?>
                               class="w-4 h-4 rounded text-amber-500 focus:ring-[#2C1A12]">
                        Featured on Homepage
                    </label>
                </div>

                <button type="submit"
                        class="px-7 py-3 min-h-[44px] rounded-2xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-bold text-sm transition-colors">
                    <?= $isEditing ? 'Save Changes' : 'Add Dish' ?>
                </button>
            </div>
        </form>
    </section>

    <!-- Search & Filter Bar -->
    <section class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm space-y-5">
        <h2 class="sr-only">Menu Catalog</h2>
        <form action="/admin/menu" method="GET" class="flex flex-col md:flex-row gap-3">
            <input type="search" name="q" value="<?= e($searchQuery) ?>" placeholder="Search dish name or description..."
                   aria-label="Search admin menu"
                   class="flex-1 px-4 py-2.5 rounded-xl border border-gray-500 focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            <select name="category" aria-label="Filter by category"
                    class="px-4 py-2.5 rounded-xl border border-gray-500 bg-white focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                <option value="">All Categories</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $categoryFilter === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="px-5 py-2.5 min-h-[44px] rounded-xl bg-amber-400 hover:bg-amber-300 text-black font-bold text-sm">
                Filter
            </button>
            <?php if ($categoryFilter !== '' || $searchQuery !== ''): ?>
                <a href="/admin/menu" class="px-4 py-2.5 min-h-[44px] inline-flex items-center justify-center rounded-xl border border-gray-500 text-sm font-semibold text-gray-800">
                    Reset
                </a>
            <?php endif; ?>
        </form>

        <!-- Menu Items Table -->
        <div class="overflow-x-auto" tabindex="0" role="region" aria-label="Menu items table">
            <table class="w-full text-sm">
                <caption class="sr-only">Alva Resto menu items catalog</caption>
                <thead>
                    <tr class="text-left text-xs text-gray-600 uppercase border-b border-gray-200">
                        <th scope="col" class="py-3 pr-3">Dish</th>
                        <th scope="col" class="py-3 px-3">Category</th>
                        <th scope="col" class="py-3 px-3 text-right">Price</th>
                        <th scope="col" class="py-3 px-3 text-center">Available</th>
                        <th scope="col" class="py-3 px-3 text-center">Featured</th>
                        <th scope="col" class="py-3 pl-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach ($items as $item): ?>
                        <?php $id = (int) $item['id']; $dishName = (string) $item['name']; ?>
                        <tr>
                            <td class="py-3 pr-3">
                                <div class="flex items-center gap-3">
                                    <img src="<?= e((string) $item['image_url']) ?>" alt="" width="48" height="48" loading="lazy" decoding="async"
                                         class="w-12 h-12 rounded-xl object-cover border border-[#E7DEC8] shrink-0">
                                    <div>
                                        <div class="font-bold text-[#2C1A12]"><?= e($dishName) ?></div>
                                        <div class="text-xs text-gray-600 max-w-xs truncate"><?= e((string) $item['description']) ?></div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-3 text-xs font-semibold text-gray-700"><?= e((string) $item['category']) ?></td>
                            <td class="py-3 px-3 text-right font-bold text-[#2C1A12]"><?= e(format_php($item['price'])) ?></td>
                            <td class="py-3 px-3 text-center">
                                <form action="/admin/menu/toggle" method="POST" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <input type="hidden" name="field" value="is_available">
                                    <button type="submit"
                                            aria-pressed="<?= (bool) $item['is_available'] ? 'true' : 'false' ?>"
                                            aria-label="Toggle availability for <?= e($dishName) ?> (currently <?= (bool) $item['is_available'] ? 'Available' : 'Sold Out' ?>)"
                                            class="px-3 py-1.5 rounded-full text-xs font-bold transition-colors <?= (bool) $item['is_available'] ? 'bg-emerald-100 text-emerald-900 hover:bg-emerald-200' : 'bg-red-100 text-red-900 hover:bg-red-200' ?>">
                                        <?= (bool) $item['is_available'] ? 'Available' : 'Sold Out' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 px-3 text-center">
                                <form action="/admin/menu/toggle" method="POST" class="inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <input type="hidden" name="field" value="is_featured">
                                    <button type="submit"
                                            aria-pressed="<?= (bool) $item['is_featured'] ? 'true' : 'false' ?>"
                                            aria-label="Toggle featured status for <?= e($dishName) ?> (currently <?= (bool) $item['is_featured'] ? 'Featured' : 'Standard' ?>)"
                                            class="px-3 py-1.5 rounded-full text-xs font-bold transition-colors <?= (bool) $item['is_featured'] ? 'bg-amber-200 text-amber-950 hover:bg-amber-300' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' ?>">
                                        <?= (bool) $item['is_featured'] ? 'Featured' : 'Standard' ?>
                                    </button>
                                </form>
                            </td>
                            <td class="py-3 pl-3 text-right whitespace-nowrap space-x-2">
                                <a href="/admin/menu?edit=<?= $id ?>"
                                   aria-label="Edit <?= e($dishName) ?>"
                                   class="inline-block px-3 py-1.5 rounded-lg bg-zinc-100 border border-gray-400 hover:bg-amber-400 text-[#2C1A12] text-xs font-bold">
                                    Edit
                                </a>
                                <form action="/admin/menu/delete" method="POST" class="inline"
                                      onsubmit="return confirm('Delete this dish? Existing order history names will remain preserved.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button type="submit"
                                            aria-label="Delete <?= e($dishName) ?>"
                                            class="px-3 py-1.5 rounded-lg bg-red-50 border border-red-300 hover:bg-red-600 hover:text-white text-red-800 text-xs font-bold transition-colors">
                                        Delete
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
