<?php

declare(strict_types=1);

/** @var array<int, array<string, mixed>> $promotions */
/** @var array<int, array<string, mixed>> $mostOrdered */
/** @var bool $usingOrderFallback */
/** @var array<int, array<string, mixed>> $trendingSearches */
/** @var array<int, array<string, mixed>> $requestedDishes */
?>
<!-- Hero Section -->
<section class="relative min-h-[82vh] flex items-center bg-black overflow-hidden">
    <img src="/assets/images/alva-bg.webp"
         alt=""
         aria-hidden="true"
         width="1600"
         height="1200"
         fetchpriority="high"
         loading="eager"
         decoding="sync"
         class="absolute inset-0 w-full h-full object-cover opacity-50">
    <div class="absolute inset-0 bg-gradient-to-b from-black/75 via-black/55 to-black/85"></div>

    <div class="relative z-10 max-w-screen-xl mx-auto px-4 sm:px-6 py-20 w-full">
        <div class="max-w-3xl mx-auto text-center">
            <span class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 text-xs sm:text-sm font-semibold tracking-wide uppercase mb-6">
                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                Open Daily: 8:00 AM – 10:00 PM • Rodriguez St., Brgy. 8, San Jose, Antique
            </span>

            <h1 class="font-display text-white text-4xl sm:text-6xl lg:text-7xl font-bold tracking-tight leading-tight mb-6">
                Welcome to <span class="text-amber-400">Alva Resto</span>
            </h1>

            <p class="text-base sm:text-xl text-gray-200 leading-relaxed max-w-2xl mx-auto mb-10">
                Pull up a chair and make yourself at home. Freshly cooked Lutong Bahay Silog meals, sizzling Sisig, Pares, Batchoy, and 99ers Combos — served hot daily from 8:00 AM – 10:00 PM.
            </p>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="/menu"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 py-4 min-h-[48px] rounded-2xl bg-amber-400 hover:bg-amber-300 text-black font-bold text-base shadow-lg transition-colors">
                    Explore &amp; Order Menu
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                    </svg>
                </a>
                <a href="/about"
                   class="w-full sm:w-auto inline-flex items-center justify-center px-8 py-4 min-h-[48px] rounded-2xl bg-white/10 hover:bg-white/20 text-white border border-white/25 font-semibold text-base backdrop-blur-sm transition-colors">
                    Our Story
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Active Promotions Banner Section -->
<?php if ($promotions !== []): ?>
<section class="py-16 bg-zinc-950 text-white border-y border-amber-500/30">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div>
                <p class="text-amber-400 text-xs font-bold uppercase tracking-widest mb-2">Live Promotions</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-white">Featured Deals &amp; Combos</h2>
            </div>
            <a href="/menu" class="inline-flex items-center gap-2 text-sm font-semibold text-amber-400 hover:text-amber-300">
                Order Promo Items Now
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
                </svg>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($promotions as $promo): ?>
                <article class="alva-card relative rounded-3xl p-7 bg-gradient-to-br from-zinc-900 to-black border border-amber-500/35 flex flex-col justify-between shadow-lg">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-5">
                            <?php if (!empty($promo['badge_text'])): ?>
                                <span class="px-3 py-1 rounded-full bg-amber-400/15 border border-amber-400/40 text-amber-300 text-xs font-bold uppercase tracking-wider">
                                    <?= e((string) $promo['badge_text']) ?>
                                </span>
                            <?php endif; ?>
                            <?php if (!empty($promo['discount_label'])): ?>
                                <span class="px-3 py-1 rounded-full bg-amber-400 text-black text-xs font-extrabold uppercase tracking-wide">
                                    <?= e((string) $promo['discount_label']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <h3 class="text-xl font-bold text-white mb-2"><?= e((string) $promo['title']) ?></h3>
                        <p class="text-sm text-gray-300 leading-relaxed"><?= e((string) $promo['subtitle']) ?></p>
                    </div>

                    <div class="mt-6 pt-4 border-t border-zinc-800">
                        <a href="/menu" class="inline-flex items-center gap-1.5 text-sm font-semibold text-amber-400 hover:text-amber-300">
                            Browse Menu
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                            </svg>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<!-- Most Ordered / House Favorites Section -->
<section class="py-16 sm:py-20 bg-[#FAF5EB]">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 mb-10">
            <div>
                <p class="text-amber-700 text-xs font-bold uppercase tracking-widest mb-2">
                    <?= $usingOrderFallback ? 'House Favorites' : 'Customer Top Picks' ?>
                </p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-[#2C1A12]">
                    <?= $usingOrderFallback ? 'Featured Silog &amp; Comfort Plates' : 'Most Ordered Dishes' ?>
                </h2>
            </div>
            <a href="/menu" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white text-sm font-semibold transition-colors">
                View Full 35-Item Menu
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-7">
            <?php foreach ($mostOrdered as $item): ?>
                <article class="alva-card bg-white rounded-3xl overflow-hidden border border-[#E7DEC8] shadow-sm flex flex-col">
                    <div class="relative aspect-[4/3] bg-zinc-100 overflow-hidden">
                        <img src="<?= e((string) $item['image_url']) ?>"
                             alt="<?= e((string) $item['name']) ?>"
                             width="400"
                             height="300"
                             loading="lazy"
                             decoding="async"
                             class="w-full h-full object-cover">
                        <span class="absolute top-3 left-3 px-3 py-1 rounded-full bg-black/80 text-amber-400 text-xs font-semibold">
                            <?= e((string) $item['category']) ?>
                        </span>
                        <?php if (!$usingOrderFallback && (int) ($item['total_ordered'] ?? 0) > 0): ?>
                            <span class="absolute top-3 right-3 px-3 py-1 rounded-full bg-amber-400 text-black text-xs font-bold">
                                <?= (int) $item['total_ordered'] ?> ordered
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="p-6 flex-1 flex flex-col justify-between">
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <h3 class="text-xl font-bold text-[#2C1A12]"><?= e((string) $item['name']) ?></h3>
                                <span class="text-lg font-extrabold text-amber-700 shrink-0"><?= e(format_php($item['price'])) ?></span>
                            </div>
                            <p class="text-sm text-gray-600 leading-relaxed mb-5"><?= e((string) $item['description']) ?></p>
                        </div>

                        <form action="/cart/add" method="POST" data-cart-add-form>
                            <?= csrf_field() ?>
                            <input type="hidden" name="menu_item_id" value="<?= (int) $item['id'] ?>">
                            <input type="hidden" name="quantity" value="1">
                            <input type="hidden" name="return_to" value="/">
                            <button type="submit"
                                    aria-label="Add <?= e((string) $item['name']) ?> to cart"
                                    class="alva-btn-press w-full py-3 px-4 min-h-[44px] rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white font-semibold text-sm">
                                Add to Cart
                            </button>
                        </form>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- Most Searched / Requested Section -->
<section class="py-16 bg-white border-y border-[#E7DEC8]">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6">
        <div class="grid lg:grid-cols-12 gap-10 items-center">
            <div class="lg:col-span-5 space-y-5">
                <p class="text-amber-700 text-xs font-bold uppercase tracking-widest">Live Cravings Analytics</p>
                <h2 class="font-display text-3xl sm:text-4xl font-bold text-[#2C1A12]">
                    Most Searched &amp; Requested
                </h2>
                <p class="text-gray-600 leading-relaxed">
                    See what diners across San Jose are craving right now. Tap any trending search to jump straight to those dishes on our live menu.
                </p>

                <div class="flex flex-wrap gap-2.5 pt-1">
                    <?php if ($trendingSearches !== []): ?>
                        <?php foreach ($trendingSearches as $trend): ?>
                            <a href="/menu?q=<?= urlencode((string) $trend['display_query']) ?>"
                               class="inline-flex items-center gap-2 px-4 py-2 min-h-[40px] rounded-full bg-[#FAF5EB] hover:bg-amber-400 text-[#2C1A12] border border-[#E7DEC8] text-sm font-semibold transition-colors">
                                <span><?= e((string) $trend['display_query']) ?></span>
                                <span class="text-xs px-2 py-0.5 rounded-full bg-black/10"><?= (int) $trend['search_count'] ?></span>
                            </a>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <?php foreach (['Tapsilog', 'Super Sisig', 'Pares', 'Batchoy', 'Kare-Kare', '99ers'] as $chip): ?>
                            <a href="/menu?q=<?= urlencode($chip) ?>"
                               class="inline-flex items-center px-4 py-2 min-h-[40px] rounded-full bg-[#FAF5EB] hover:bg-amber-400 text-[#2C1A12] border border-[#E7DEC8] text-sm font-semibold transition-colors">
                                <?= e($chip) ?>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-5">
                <?php foreach ($requestedDishes as $dish): ?>
                    <a href="/menu?q=<?= urlencode((string) $dish['name']) ?>"
                       class="alva-card bg-[#FAF5EB] rounded-2xl overflow-hidden border border-[#E7DEC8] group">
                        <div class="aspect-[4/3] overflow-hidden bg-zinc-100">
                            <img src="<?= e((string) $dish['image_url']) ?>"
                                 alt=""
                                 width="400"
                                 height="300"
                                 loading="lazy"
                                 decoding="async"
                                 class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300">
                        </div>
                        <div class="p-4">
                            <p class="text-xs text-amber-700 font-semibold"><?= e((string) $dish['category']) ?></p>
                            <h3 class="font-bold text-[#2C1A12] mt-0.5 truncate"><?= e((string) $dish['name']) ?></h3>
                            <p class="text-sm font-bold text-amber-700 mt-1"><?= e(format_php($dish['price'])) ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- Discover Alva Resto Pillars -->
<section class="py-16 sm:py-20 bg-[#FAF5EB]">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-12">
            <h2 class="font-display text-3xl sm:text-4xl font-bold text-[#2C1A12] mb-3">Discover Alva Resto</h2>
            <div class="h-1.5 w-20 bg-amber-500 mx-auto rounded-full"></div>
            <p class="mt-5 text-gray-600 max-w-2xl mx-auto text-base sm:text-lg">
                What makes us a favorite Silog House in San Jose de Buenavista — from sizzling cast-iron plates to warm Filipino hospitality.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="bg-white p-8 rounded-3xl border border-[#E7DEC8] shadow-sm">
                <div class="w-14 h-14 bg-amber-100 text-amber-700 rounded-2xl flex items-center justify-center mb-6">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m6-2a10 10 0 11-20 0 10 10 0 0120 0z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#2C1A12] mb-2">Open 8:00 AM – 10:00 PM</h3>
                <p class="text-gray-600 text-sm leading-relaxed mb-5">Ready daily for morning breakfasts, student lunches, family dinners, and evening cravings.</p>
                <a href="/about" class="text-sm font-bold text-amber-700 hover:text-amber-800">Read Our Story &rarr;</a>
            </div>

            <div class="bg-white p-8 rounded-3xl border border-[#E7DEC8] shadow-sm">
                <div class="w-14 h-14 bg-amber-100 text-amber-700 rounded-2xl flex items-center justify-center mb-6">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#2C1A12] mb-2">The Vibe &amp; Gallery</h3>
                <p class="text-gray-600 text-sm leading-relaxed mb-5">Take a look at our cozy space on Rodriguez Street and snapshots of our best-selling plates.</p>
                <a href="/gallery" class="text-sm font-bold text-amber-700 hover:text-amber-800">See Gallery &rarr;</a>
            </div>

            <div class="bg-white p-8 rounded-3xl border border-[#E7DEC8] shadow-sm">
                <div class="w-14 h-14 bg-amber-100 text-amber-700 rounded-2xl flex items-center justify-center mb-6">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z"/>
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>
                    </svg>
                </div>
                <h3 class="text-xl font-bold text-[#2C1A12] mb-2">Find Us Easily</h3>
                <p class="text-gray-600 text-sm leading-relaxed mb-5">Located right in Brgy. 8, San Jose de Buenavista, Antique. Dine in, pick up, or order delivery.</p>
                <a href="/contact" class="text-sm font-bold text-amber-700 hover:text-amber-800">Get Directions &rarr;</a>
            </div>
        </div>
    </div>
</section>
