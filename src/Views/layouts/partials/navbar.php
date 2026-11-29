<?php

declare(strict_types=1);

use App\Core\Auth;

$current = current_path();
$user = Auth::user();
$cartCount = cart_item_count();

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
    <nav class="max-w-screen-xl mx-auto px-4 sm:px-6 py-3 flex items-center justify-between gap-4" aria-label="Primary Navigation">
        <a href="/" class="flex items-center gap-3 shrink-0 group">
            <img src="/assets/images/alva-logo.webp"
                 width="48"
                 height="48"
                 class="h-12 w-12 rounded-full border-2 border-amber-400 shadow-md object-cover transition-transform duration-200 group-hover:scale-105"
                 alt="">
            <div>
                <span class="block text-white text-lg sm:text-xl font-bold leading-tight font-display">Alva Resto</span>
                <span class="block text-amber-400 text-xs font-medium tracking-wide">Silog House • Open 24/7</span>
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

        <div class="flex items-center gap-2 sm:gap-3">
            <a href="/cart"
               aria-label="Shopping cart with <?= $cartCount ?> items"
               class="relative inline-flex items-center gap-2 px-3.5 py-2 min-h-[44px] rounded-xl bg-zinc-900 border border-zinc-700 hover:border-amber-400 text-white text-sm font-medium transition-colors">
                <svg class="w-5 h-5 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 5h12m-8 4a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/>
                </svg>
                <span class="hidden sm:inline">Cart</span>
                <span class="inline-flex items-center justify-center min-w-[22px] h-[22px] px-1.5 rounded-full bg-amber-400 text-black text-xs font-bold">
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
                    class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl text-amber-400 hover:bg-zinc-900 border border-zinc-800"
                    aria-controls="mobile-nav-menu"
                    aria-expanded="false"
                    aria-label="Toggle navigation menu">
                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>
    </nav>

    <nav id="mobile-nav-menu" aria-label="Mobile Navigation" class="hidden lg:hidden bg-zinc-950 border-t border-zinc-800 px-4 pb-4 pt-2">
        <div class="flex flex-col gap-1">
            <?php foreach ($navItems as $item): ?>
                <?php $isActive = $current === $item['href']; ?>
                <a href="<?= e($item['href']) ?>"
                   class="px-4 py-3 rounded-xl text-sm font-medium <?= $isActive ? 'bg-amber-500/15 text-amber-400 font-semibold' : 'text-gray-200 hover:bg-zinc-900 hover:text-amber-400' ?>"
                   <?= $isActive ? 'aria-current="page"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>

            <div class="border-t border-zinc-800 my-2 pt-2 flex flex-col gap-2">
                <?php if ($user !== null): ?>
                    <a href="/orders" class="px-4 py-3 rounded-xl text-sm font-medium text-gray-200 hover:bg-zinc-900">
                        My Orders (<?= e($user['fullname']) ?>)
                    </a>
                    <?php if (Auth::isAdmin()): ?>
                        <a href="/admin" class="px-4 py-3 rounded-xl text-sm font-semibold bg-amber-500/15 text-amber-300">
                            Admin Dashboard
                        </a>
                    <?php endif; ?>
                    <form action="/logout" method="POST">
                        <?= csrf_field() ?>
                        <button type="submit" class="w-full text-left px-4 py-3 rounded-xl text-sm font-medium text-red-300 hover:bg-zinc-900">
                            Logout
                        </button>
                    </form>
                <?php else: ?>
                    <a href="/login" class="px-4 py-3 rounded-xl text-sm font-medium text-gray-200 hover:bg-zinc-900">
                        Customer Login
                    </a>
                    <a href="/register" class="px-4 py-3 rounded-xl text-sm font-bold text-center bg-amber-400 text-black hover:bg-amber-300">
                        Create Account
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>
