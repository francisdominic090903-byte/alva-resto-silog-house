<?php

declare(strict_types=1);

/** @var array<int, array{src: string, alt: string}> $photos */
?>
<section class="py-12 sm:py-16 bg-[#FAF5EB]">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6">
        <div class="text-center mb-14">
            <p class="text-amber-700 text-xs font-bold uppercase tracking-widest mb-2">Inside Alva Resto</p>
            <h1 class="font-display text-4xl sm:text-5xl md:text-6xl font-bold tracking-tight text-[#2C1A12] mb-4">
                Our Gallery
            </h1>
            <p class="text-base sm:text-lg text-[#2C1A12]/80 max-w-2xl mx-auto">
                A glimpse of our sizzling silog favorites, menu board, and the warm community moments waiting for you at Rodriguez Street.
            </p>
        </div>

        <!-- Alva Special Spotlight -->
        <div class="bg-white rounded-[2rem] p-6 sm:p-10 shadow-sm border border-[#E7DEC8] mb-12">
            <div class="grid lg:grid-cols-2 gap-10 items-center">
                <div class="relative group overflow-hidden rounded-3xl">
                    <span class="absolute top-4 left-4 z-10 bg-amber-400 text-black text-xs font-extrabold uppercase tracking-wider px-4 py-2 rounded-full shadow-md">
                        Most Loved Order
                    </span>
                    <img src="/assets/menu/supersisig.webp"
                         alt="Alva Special Sizzling Super Sisig served on cast iron"
                         width="800"
                         height="600"
                         fetchpriority="high"
                         loading="eager"
                         decoding="sync"
                         class="w-full h-[340px] sm:h-[400px] object-cover transition-transform duration-500 group-hover:scale-105">
                </div>

                <div>
                    <h2 class="font-display text-3xl md:text-4xl font-bold text-[#2C1A12] mb-5">The Alva Special</h2>
                    <p class="text-base sm:text-lg text-gray-700 leading-relaxed mb-6">
                        Our signature sizzling plate is a masterclass in flavor: savory, finely chopped crispy pork seasoned with our secret Alva spice blend, served steaming hot on a cast-iron plate with fragrant garlic rice and a freshly fried egg.
                    </p>
                    <div class="flex flex-wrap items-center gap-4">
                        <span class="inline-flex items-center gap-2 text-amber-700 font-bold text-sm">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 18.657A8 8 0 016.343 7.343S7 9 9 10c0-2 .5-5 2.986-7C14 5 16.09 5.777 17.656 7.343A7.975 7.975 0 0120 13a7.975 7.975 0 01-2.343 5.657z"/>
                            </svg>
                            Cooked Fresh Upon Order
                        </span>
                        <a href="/menu?q=Sisig" class="inline-flex items-center px-5 py-2.5 rounded-xl bg-[#2C1A12] hover:bg-amber-500 hover:text-black text-white text-sm font-semibold transition-colors">
                            Order Sisig Now
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Menu Board Feature -->
        <div class="bg-black text-white rounded-[2rem] p-6 sm:p-10 mb-16 border border-amber-500/30">
            <div class="grid lg:grid-cols-12 gap-8 items-center">
                <div class="lg:col-span-5 space-y-3">
                    <span class="text-amber-400 text-xs font-bold uppercase tracking-widest">In-Store Menu Board</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-bold">Classic Silog House Pricing</h2>
                    <p class="text-gray-300 text-sm leading-relaxed">
                        Every plate on our Rodriguez Street board is now live in our online ordering menu with the exact same honest prices.
                    </p>
                </div>
                <div class="lg:col-span-7 overflow-hidden rounded-2xl border border-zinc-800">
                    <img src="/assets/images/menu-board.webp"
                         alt="Alva Resto Silog House physical menu board"
                         width="900"
                         height="600"
                         loading="lazy"
                         decoding="async"
                         class="w-full h-72 sm:h-80 object-cover">
                </div>
            </div>
        </div>

        <!-- 16 Customer & Ambiance Photos -->
        <div class="mb-8">
            <h2 class="font-display text-3xl font-bold text-[#2C1A12]">Good Food, Better Company</h2>
            <p class="text-gray-700 mt-2">See why diners keep coming back daily from 8:00 AM – 10:00 PM for the Alva Resto vibe.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($photos as $photo): ?>
                <div class="cv-auto overflow-hidden rounded-3xl shadow-sm border border-[#E7DEC8] bg-white h-72">
                    <img src="<?= e($photo['src']) ?>"
                         alt="<?= e($photo['alt']) ?>"
                         width="600"
                         height="450"
                         loading="lazy"
                         decoding="async"
                         class="w-full h-full object-cover hover:scale-105 transition-transform duration-500">
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
