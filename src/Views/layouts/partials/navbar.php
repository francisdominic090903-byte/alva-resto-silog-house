<?php

declare(strict_types=1);

use App\Core\Auth;

$current = current_path();
$user = Auth::user();
$cartCount = cart_item_count();
$cartNoun = $cartCount === 1 ? 'item' : 'items';

$navItems = [
    ['href' => '/', 'label' => 'Home'],
    ['href' => '/about', 'label' => 'About'],
    ['href' => '/menu', 'label' => 'Menu'],
    ['href' => '/gallery', 'label' => 'Gallery'],
    ['href' => '/contact', 'label' => 'Contact'],
];
?>
<a href="#main-content"
   class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-amber-400 focus:text-black focus:font-semibold">
    Skip to main content
</a>

<header class="bg-black fixed w-full z-50 top-0 border-b border-amber-500/90 shadow-lg">
    <nav class="max-w-screen-xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-3 sm:gap-4" aria-label="Primary Navigation">
        <a href="/" class="flex items-center gap-3 min-w-0 shrink group">
            <img src="/assets/images/alva-logo.webp"
                 width="48"
                 height="48"
                 class="h-12 w-12 shrink-0 rounded-full border-2 border-amber-400 shadow-md object-cover transition-transform duration-200 group-hover:scale-105"
                 alt="">
            <div class="min-w-0">
                <span class="block whitespace-nowrap text-white text-lg sm:text-xl font-bold leading-tight font-display">Alva Resto</span>
                <span class="block whitespace-nowrap text-amber-400 text-xs font-medium tracking-wide">Silog House<span class="hidden md:inline"> • 8:00 AM – 10:00 PM</span></span>
            </div>
        </a>

        <div class="hidden lg:flex items-center gap-7 text-sm font-medium text-white">
            <?php foreach ($navItems as $item): ?>
                <?php $isActive = $current === $item['href']; ?>
                <a href="<?= e($item['href']) ?>"
                   class="nav-link py-1.5 <?= $isActive ? 'active text-amber-400 font-semibold' : 'text-gray-200 hover:text-amber-400' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            <a href="/cart"
               data-cart-link
               aria-label="Shopping cart with <?= $cartCount ?> <?= $cartNoun ?>"
               class="relative inline-flex items-center gap-2 px-3 sm:px-3.5 py-2 min-h-[44px] rounded-xl bg-zinc-900 border border-zinc-700 hover:border-amber-400 text-white text-sm font-medium transition-colors">
                <svg class="w-5 h-5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 5h12m-8 4a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/>
                </svg>
                <span class="hidden sm:inline">Cart</span>
                <span data-cart-badge class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-amber-400 text-black text-xs font-bold">
                    <?= $cartCount ?>
                </span>
            </a>

            <div class="hidden lg:flex items-center gap-2">
                <?php if ($user !== null): ?>
                    <a href="/orders"
                       class="inline-flex items-center px-3.5 py-2 min-h-[44px] rounded-xl text-sm font-medium text-gray-200 hover:text-amber-400 transition-colors">
                        My Orders
                    </a>
                    <?php if (Auth::isAdmin()): ?>
                        <a href="/admin"
                           class="inline-flex items-center px-3.5 py-2 min-h-[44px] rounded-xl bg-amber-500/15 border border-amber-400/50 text-amber-300 hover:bg-amber-400 hover:text-black text-sm font-semibold transition-colors">
                            Admin
                        </a>
                    <?php endif; ?>
                    <form action="/logout" method="POST" class="inline">
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="inline-flex items-center px-3.5 py-2 min-h-[44px] rounded-xl bg-zinc-800 hover:bg-zinc-700 text-gray-200 text-sm font-medium transition-colors">
                            Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a href="/login"
                       class="inline-flex items-center px-3.5 py-2 min-h-[44px] rounded-xl text-sm font-medium text-gray-200 hover:text-amber-400 transition-colors">
                        Login
                    </a>
                    <a href="/register"
                       class="inline-flex items-center px-4 py-2 min-h-[44px] rounded-xl bg-amber-400 hover:bg-amber-300 text-black text-sm font-bold transition-colors">
                        Sign Up
                    </a>
                <?php endif; ?>
            </div>

            <button id="mobile-nav-toggle"
                    type="button"
                    class="alva-btn-press lg:hidden inline-flex shrink-0 items-center justify-center min-w-[44px] min-h-[44px] rounded-xl bg-zinc-900 text-amber-400 border border-amber-400/60 hover:bg-amber-400 hover:text-black"
                    aria-controls="mobile-nav-menu"
                    aria-expanded="false"
                    aria-haspopup="dialog"
                    aria-label="Open navigation menu">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>
    </nav>
</header>

<!-- Mobile-only slide-over drawer (hidden at the lg breakpoint where desktop links appear) -->
<div id="mobile-drawer-root" class="alva-drawer-root lg:hidden fixed inset-0 z-[60]" hidden>
    <div class="alva-drawer-backdrop absolute inset-0 bg-black/65 backdrop-blur-sm" data-drawer-close aria-hidden="true"></div>

    <aside id="mobile-nav-menu"
           role="dialog"
           aria-modal="true"
           aria-label="Site navigation"
           class="alva-drawer-panel absolute inset-y-0 right-0 w-72 max-w-[85vw] flex flex-col bg-[#14110F] text-[#FAF5EB] border-l-2 border-[#F59E0B]/60 shadow-[-24px_0_60px_-20px_rgba(0,0,0,0.85)]">
        <div class="flex items-center justify-between gap-3 px-5 py-4 border-b border-[#E7DEC8]/15">
            <div class="min-w-0">
                <span class="block whitespace-nowrap font-display text-lg font-bold leading-tight text-[#FAF5EB]">Alva Resto</span>
                <span class="block whitespace-nowrap text-xs font-medium tracking-wide text-amber-400">Silog House</span>
            </div>
            <button type="button"
                    data-drawer-close
                    aria-label="Close navigation menu"
                    class="alva-btn-press w-11 h-11 -mr-2 inline-flex items-center justify-center rounded-xl text-[#E7DEC8]/80 hover:text-[#FAF5EB] hover:bg-[#F59E0B]/15 shrink-0">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>
        </div>

        <nav aria-label="Mobile Navigation" class="flex-1 overflow-y-auto px-3 py-4">
            <ul class="flex flex-col gap-1">
                <?php foreach ($navItems as $item): ?>
                    <?php $isActive = $current === $item['href']; ?>
                    <li>
                        <a href="<?= e($item['href']) ?>"
                           class="flex items-center min-h-[48px] px-4 rounded-xl text-[15px] transition-colors <?= $isActive ? 'bg-[#F59E0B]/15 text-amber-400 font-semibold border-l-4 border-amber-400' : 'font-medium text-[#FAF5EB] hover:bg-white/5 hover:text-amber-400' ?>"
                           <?= $isActive ? 'aria-current="page"' : '' ?>>
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
                <li>
                    <a href="/cart"
                       data-cart-link
                       aria-label="Shopping cart with <?= $cartCount ?> <?= $cartNoun ?>"
                       class="flex items-center justify-between min-h-[48px] px-4 rounded-xl text-[15px] transition-colors <?= $current === '/cart' ? 'bg-[#F59E0B]/15 text-amber-400 font-semibold border-l-4 border-amber-400' : 'font-medium text-[#FAF5EB] hover:bg-white/5 hover:text-amber-400' ?>"
                       <?= $current === '/cart' ? 'aria-current="page"' : '' ?>>
                        <span>Cart</span>
                        <span data-cart-badge class="inline-flex items-center justify-center min-w-[24px] h-6 px-1.5 rounded-full bg-amber-400 text-black text-xs font-bold">
                            <?= $cartCount ?>
                        </span>
                    </a>
                </li>
            </ul>

            <div class="mt-4 pt-4 border-t border-[#E7DEC8]/15 flex flex-col gap-2">
                <?php if ($user !== null): ?>
                    <a href="/orders"
                       class="flex items-center min-h-[48px] px-4 rounded-xl text-[15px] font-medium text-[#FAF5EB] hover:bg-white/5 hover:text-amber-400 transition-colors">
                        My Orders
                    </a>
                    <?php if (Auth::isAdmin()): ?>
                        <a href="/admin"
                           class="flex items-center min-h-[48px] px-4 rounded-xl text-[15px] font-semibold bg-amber-500/15 border border-amber-400/40 text-amber-300 hover:bg-amber-400 hover:text-black transition-colors">
                            Admin Dashboard
                        </a>
                    <?php endif; ?>
                    <form action="/logout" method="POST">
                        <?= csrf_field() ?>
                        <button type="submit"
                                class="w-full flex items-center min-h-[48px] px-4 rounded-xl text-[15px] font-medium text-red-300 hover:bg-white/5 transition-colors text-left">
                            Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a href="/login"
                       class="flex items-center min-h-[48px] px-4 rounded-xl text-[15px] font-medium text-[#FAF5EB] hover:bg-white/5 hover:text-amber-400 transition-colors">
                        Login
                    </a>
                    <a href="/register"
                       class="flex items-center justify-center min-h-[48px] px-4 rounded-xl text-[15px] font-bold bg-[#F59E0B] hover:bg-[#FBBF24] text-black transition-colors">
                        Sign Up
                    </a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="px-5 py-4 border-t border-[#E7DEC8]/15 text-xs leading-relaxed text-[#E7DEC8]/80">
            <p class="font-semibold text-amber-300">Open Daily: 8:00 AM – 10:00 PM</p>
            <p class="mt-1">Rodriguez Street, Brgy. 8, San Jose de Buenavista, Antique</p>
        </div>
    </aside>
</div>
