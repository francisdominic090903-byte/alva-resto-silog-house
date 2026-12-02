<?php

declare(strict_types=1);
?>
<footer class="bg-black text-white border-t border-amber-500/40 py-14 mt-auto">
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-10 items-start pb-10 border-b border-zinc-800">
            <div>
                <div class="flex items-center gap-4 mb-4">
                    <img src="/assets/images/alva-logo.webp"
                         width="56"
                         height="56"
                         loading="lazy"
                         decoding="async"
                         class="h-14 w-14 rounded-full border-2 border-amber-400 object-cover"
                         alt="">
                    <div>
                        <p class="text-amber-400 font-bold text-xl font-display tracking-wide">ALVA RESTO</p>
                        <p class="text-xs text-gray-400 uppercase tracking-widest">Silog House • Since 2022</p>
                    </div>
                </div>
                <p class="text-sm text-gray-300 leading-relaxed max-w-sm">
                    Hearty, freshly cooked Filipino comfort food — Silog meals, Unli Sisig, Pares, Batchoy, Kare-Kare, and 99ers Combos served daily from 8:00 AM – 10:00 PM.
                </p>
            </div>

            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-amber-400 mb-3">Quick Links</h2>
                <ul class="space-y-1 text-sm text-gray-300">
                    <li><a href="/" class="inline-block py-1.5 hover:text-amber-400 transition-colors">Home</a></li>
                    <li><a href="/menu" class="inline-block py-1.5 hover:text-amber-400 transition-colors">Order Menu</a></li>
                    <li><a href="/about" class="inline-block py-1.5 hover:text-amber-400 transition-colors">Our Story</a></li>
                    <li><a href="/gallery" class="inline-block py-1.5 hover:text-amber-400 transition-colors">Gallery</a></li>
                    <li><a href="/contact" class="inline-block py-1.5 hover:text-amber-400 transition-colors">Contact &amp; Directions</a></li>
                </ul>
            </div>

            <div>
                <h2 class="text-sm font-semibold uppercase tracking-wider text-amber-400 mb-3">Visit &amp; Connect</h2>
                <ul class="space-y-2.5 text-sm text-gray-300">
                    <li>Rodriguez Street, Brgy. 8, San Jose de Buenavista, Antique 5700</li>
                    <li>Hours: <span class="text-amber-300 font-semibold">8:00 AM – 10:00 PM Daily</span></li>
                    <li>
                        Phone:
                        <a href="tel:09976123892" class="text-white hover:text-amber-400 font-medium transition-colors py-1 inline-block">
                            0997 612 3892
                        </a>
                    </li>
                    <li class="pt-2 flex items-center gap-3">
                        <a href="https://www.facebook.com/messages/t/134880159712635/"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[40px] rounded-xl bg-zinc-900 hover:bg-amber-400 hover:text-black text-xs font-semibold border border-zinc-700 transition-colors">
                            Messenger<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                        <a href="https://web.facebook.com/profile.php?id=61551916154605"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-4 py-2.5 min-h-[40px] rounded-xl bg-zinc-900 hover:bg-amber-400 hover:text-black text-xs font-semibold border border-zinc-700 transition-colors">
                            Facebook Page<span class="sr-only"> (opens in a new tab)</span>
                        </a>
                    </li>
                </ul>
            </div>
        </div>

        <div class="pt-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-gray-400">
            <p>&copy; <?= date('Y') ?> Alva Resto Silog House. All Rights Reserved.</p>
            <p>Rodriguez Street, Brgy. 8, San Jose, Antique • Open Daily: 8:00 AM – 10:00 PM</p>
        </div>
    </div>
</footer>
