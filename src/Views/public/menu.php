<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $items */
/** @var array<string, int> $categories */
/** @var int $totalAllItems */
/** @var string $selectedCategory */
/** @var string $searchQuery */
/** @var array<int, array<string, mixed>> $trendingChips */

$currentReturnUrl = '/menu';
$queryArgs = [];
if ($selectedCategory !== '') {
    $queryArgs['category'] = $selectedCategory;
}
if ($searchQuery !== '') {
    $queryArgs['q'] = $searchQuery;
}
if ($queryArgs !== []) {
    $currentReturnUrl .= '?' . http_build_query($queryArgs);
}
?>
<section class="py-12 bg-[#2C1A12] text-white border-b border-amber-500/30">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6 text-center">
        <p class="text-amber-400 text-xs font-bold uppercase tracking-widest mb-2">Freshly Cooked Daily • 8:00 AM – 10:00 PM</p>
        <h1 class="font-display text-4xl md:text-5xl font-bold tracking-tight">Our Menu</h1>
        <p class="mt-3 text-amber-200 text-base sm:text-lg max-w-2xl mx-auto">
            Tasty • Fresh • Made with Love in San Jose, Antique
        </p>
    </div>
</section>

<section class="max-w-screen-xl mx-auto px-4 sm:px-6 py-10">
    <!-- Live Search & Trending Chips -->
    <div class="bg-white rounded-3xl p-6 border border-[#E7DEC8] shadow-sm mb-8">
        <form action="/menu" method="GET" class="flex flex-col sm:flex-row gap-3 items-stretch sm:items-center">
            <?php if ($selectedCategory !== ''): ?>
                <input type="hidden" name="category" value="<?= e($selectedCategory) ?>">
            <?php endif; ?>

            <div class="relative flex-1">
                <label for="menu-search-input" class="sr-only">Search menu dishes</label>
                <svg class="w-5 h-5 text-gray-400 absolute left-4 top-1/2 -translate-y-1/2 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.3-4.3"/>
                </svg>
                <input id="menu-search-input"
                       type="search"
                       name="q"
                       value="<?= e($searchQuery) ?>"
                       placeholder="Search Tapsilog, Unli Sisig, Pares, Batchoy, 99ers..."
                       class="w-full pl-12 pr-4 py-3.5 rounded-2xl border border-gray-500 bg-[#FAF5EB]/50 text-[#2C1A12] focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
            </div>

            <button type="submit"
                    class="px-7 py-3.5 min-h-[48px] rounded-2xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-semibold transition-colors">
                Search Menu
            </button>

            <?php if ($searchQuery !== '' || $selectedCategory !== ''): ?>
                <a href="/menu"
                   class="inline-flex items-center justify-center px-5 py-3.5 min-h-[48px] rounded-2xl border border-gray-500 hover:bg-gray-100 text-sm font-semibold text-gray-800 transition-colors">
                    Reset
                </a>
            <?php endif; ?>
        </form>

        <div class="mt-4 flex flex-wrap items-center gap-2">
            <span class="text-xs font-bold uppercase tracking-wider text-gray-600 mr-1">Trending:</span>
            <?php if ($trendingChips !== []): ?>
                <?php foreach ($trendingChips as $chip): ?>
                    <a href="/menu?q=<?= e(urlencode((string) $chip['label'])) ?>"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-[#FAF5EB] hover:bg-amber-400 text-[#2C1A12] border border-gray-500 text-xs font-semibold transition-colors">
                        <span><?= e((string) $chip['label']) ?></span>
                        <span class="text-[11px] opacity-80">(<?= (int) $chip['hits'] ?><span class="sr-only"> searches</span>)</span>
                    </a>
                <?php endforeach; ?>
            <?php else: ?>
                <?php foreach (['Tapsilog', 'Sisig', 'Pares', 'Batchoy', 'Kare-Kare', '99ers'] as $starter): ?>
                    <a href="/menu?q=<?= e(urlencode($starter)) ?>"
                       class="inline-flex items-center px-3.5 py-2 rounded-full bg-[#FAF5EB] hover:bg-amber-400 text-[#2C1A12] border border-gray-500 text-xs font-semibold transition-colors">
                        <?= e($starter) ?>
                    </a>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Category Filter Pills -->
    <nav class="flex flex-wrap gap-2.5 justify-center mb-10" aria-label="Menu Categories">
        <?php
        $allHref = $searchQuery !== '' ? '/menu?q=' . urlencode($searchQuery) : '/menu';
        $isAllActive = $selectedCategory === '';
        ?>
        <a href="<?= e($allHref) ?>"
           <?= $isAllActive ? 'aria-current="page"' : '' ?>
           class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full text-sm font-semibold border transition-colors <?= $isAllActive ? 'bg-amber-400 text-black border-[#2C1A12] ring-2 ring-[#2C1A12] underline underline-offset-4 shadow-sm' : 'bg-white text-[#2C1A12] border-amber-700 hover:bg-amber-100' ?>">
            <span>All Dishes</span>
            <span class="text-xs px-2 py-0.5 rounded-full <?= $isAllActive ? 'bg-black/15' : 'bg-amber-100 text-amber-900' ?>"><?= $totalAllItems ?><span class="sr-only"> dishes</span></span>
        </a>

        <?php foreach ($categories as $catName => $catCount): ?>
            <?php
            $catParams = ['category' => $catName];
            if ($searchQuery !== '') {
                $catParams['q'] = $searchQuery;
            }
            $catHref = '/menu?' . http_build_query($catParams);
            $isActive = $selectedCategory === $catName;
            ?>
            <a href="<?= e($catHref) ?>"
               <?= $isActive ? 'aria-current="page"' : '' ?>
               class="inline-flex items-center gap-2 px-5 py-2.5 min-h-[44px] rounded-full text-sm font-semibold border transition-colors <?= $isActive ? 'bg-amber-400 text-black border-[#2C1A12] ring-2 ring-[#2C1A12] underline underline-offset-4 shadow-sm' : 'bg-white text-[#2C1A12] border-amber-700 hover:bg-amber-100' ?>">
                <span><?= e($catName) ?></span>
                <span class="text-xs px-2 py-0.5 rounded-full <?= $isActive ? 'bg-black/15' : 'bg-amber-100 text-amber-900' ?>"><?= $catCount ?><span class="sr-only"> dishes</span></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <!-- Result Summary -->
    <div class="flex items-center justify-between mb-6 text-sm text-gray-600">
        <p>
            Showing <strong class="text-[#2C1A12]"><?= count($items) ?></strong>
            <?= count($items) === 1 ? 'dish' : 'dishes' ?>
            <?php if ($selectedCategory !== ''): ?>
                in <strong class="text-[#2C1A12]"><?= e($selectedCategory) ?></strong>
            <?php endif; ?>
            <?php if ($searchQuery !== ''): ?>
                matching "<strong class="text-[#2C1A12]"><?= e($searchQuery) ?></strong>"
            <?php endif; ?>
        </p>
    </div>

    <!-- Menu Grid -->
    <?php if ($items === []): ?>
        <div class="bg-white rounded-3xl p-12 text-center border border-[#E7DEC8] shadow-sm max-w-xl mx-auto">
            <div class="w-14 h-14 mx-auto mb-4 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center">
                <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path stroke-linecap="round" d="m21 21-4.3-4.3"/>
                </svg>
            </div>
            <h2 class="text-2xl font-bold text-[#2C1A12] mb-2">No dishes matched your filter</h2>
            <?php if ($searchQuery !== ''): ?>
                <p class="text-gray-700 text-sm mb-6">
                    We logged "<span class="font-semibold"><?= e($searchQuery) ?></span>" in our customer demand tracker so our kitchen knows what you're looking for!
                </p>
            <?php else: ?>
                <p class="text-gray-700 text-sm mb-6">
                    No dishes are currently listed under that category. Try viewing all available menu items below.
                </p>
            <?php endif; ?>
            <a href="/menu" class="inline-flex items-center px-6 py-3 rounded-xl bg-amber-400 hover:bg-amber-300 text-black font-bold text-sm transition-colors">
                Show All Menu Items
            </a>
        </div>
    <?php else: ?>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
            <?php foreach ($items as $idx => $item): ?>
                <?php $available = (bool) $item['is_available']; ?>
                <article class="alva-card <?= $idx >= 3 ? 'cv-auto' : '' ?> bg-white rounded-3xl overflow-hidden border border-[#E7DEC8] shadow-sm flex flex-col">
                    <div class="relative aspect-[4/3] bg-zinc-100 overflow-hidden">
                        <img src="<?= e((string) $item['image_url']) ?>"
                             width="400"
                             height="300"
                             <?= $idx < 3 ? ($idx === 0 ? 'fetchpriority="high" loading="eager"' : 'loading="eager"') : 'loading="lazy" decoding="async"' ?>
                             alt="<?= e((string) $item['name']) ?>"
                             class="w-full h-full object-cover <?= $available ? '' : 'grayscale opacity-75' ?>">
                        <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-black/85 text-amber-300 text-xs font-semibold">
                            <?= e((string) $item['category']) ?>
                        </span>
                        <?php if (!$available): ?>
                            <span class="absolute top-3 right-3 px-3 py-1 rounded-full bg-red-700 text-white text-xs font-bold uppercase">
                                Sold Out
                            </span>
                        <?php elseif ((bool) $item['is_featured']): ?>
                            <span class="absolute top-3 right-3 px-3 py-1 rounded-full bg-amber-400 text-black text-xs font-bold">
                                House Favorite
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <h2 class="text-xl font-bold text-[#2C1A12]"><?= e((string) $item['name']) ?></h2>
                                <span class="text-lg font-extrabold text-amber-800 shrink-0">
                                    <?= e(format_php($item['price'])) ?>
                                </span>
                            </div>
                            <p class="text-sm text-gray-700 leading-relaxed mb-5">
                                <?= e((string) $item['description']) ?>
                            </p>
                        </div>

                        <?php if ($available): ?>
                            <form action="/cart/add" method="POST" data-cart-add-form class="flex items-center gap-2">
                                <?= csrf_field() ?>
                                <input type="hidden" name="menu_item_id" value="<?= (int) $item['id'] ?>">
                                <input type="hidden" name="return_to" value="<?= e($currentReturnUrl) ?>">
                                <label for="qty-<?= (int) $item['id'] ?>" class="sr-only">Quantity for <?= e((string) $item['name']) ?></label>
                                <input id="qty-<?= (int) $item['id'] ?>"
                                       type="number"
                                       name="quantity"
                                       value="1"
                                       min="1"
                                       max="20"
                                       class="w-20 px-3 py-2.5 min-h-[44px] rounded-xl border border-gray-500 text-center text-sm font-semibold focus:border-[#2C1A12] focus:ring-2 focus:ring-[#2C1A12]">
                                <button type="submit"
                                        aria-label="Add <?= e((string) $item['name']) ?> to cart"
                                        class="alva-btn-press flex-1 py-2.5 px-4 min-h-[44px] rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-semibold text-sm">
                                    Add to Cart
                                </button>
                            </form>
                        <?php else: ?>
                            <button type="button"
                                    disabled
                                    aria-label="<?= e((string) $item['name']) ?> is currently unavailable"
                                    class="w-full py-2.5 px-4 min-h-[44px] rounded-xl bg-gray-200 text-gray-700 font-semibold text-sm cursor-not-allowed">
                                Currently Unavailable
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
