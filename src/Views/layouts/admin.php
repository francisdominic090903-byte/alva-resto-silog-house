<?php

declare(strict_types=1);

use App\Core\Auth;

$adminTitle = isset($title) && is_string($title) && $title !== ''
    ? $title . ' | Admin • Alva Resto'
    : 'Admin Panel | Alva Resto Silog House';
$current = current_path();
$adminUser = Auth::user();

$adminNav = [
    ['href' => '/admin', 'label' => 'Dashboard'],
    ['href' => '/admin/menu', 'label' => 'Menu Management'],
    ['href' => '/admin/orders', 'label' => 'Orders'],
    ['href' => '/admin/promotions', 'label' => 'Promotions'],
    ['href' => '/admin/emails', 'label' => 'Promo Email Center'],
    ['href' => '/admin/logs', 'label' => 'Activity Logs'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($adminTitle) ?></title>
    <link rel="icon" type="image/webp" href="/assets/images/alva-logo.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Inter', 'system-ui', 'sans-serif'],
                        display: ['Playfair Display', 'Georgia', 'serif']
                    }
                }
            }
        };
    </script>
    <link rel="stylesheet" href="<?= e(asset_url('/assets/css/alva.css')) ?>">
</head>
<body class="bg-[#FAF5EB] text-[#2C1A12] min-h-screen flex flex-col lg:flex-row antialiased">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[60] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-amber-400 focus:text-black focus:font-semibold">
        Skip to main content
    </a>

    <aside aria-label="Admin sidebar" class="bg-black text-white w-full lg:w-64 shrink-0 border-b lg:border-b-0 lg:border-r border-amber-500/40 flex flex-col">
        <div class="p-5 flex items-center justify-between lg:justify-start gap-3 border-b border-zinc-800">
            <a href="/admin" class="flex items-center gap-3">
                <img src="/assets/images/alva-logo.webp" width="40" height="40" class="w-10 h-10 rounded-full border-2 border-amber-400 object-cover" alt="">
                <div>
                    <span class="block font-bold text-white font-display">Alva Resto</span>
                    <span class="block text-xs text-amber-400 font-semibold">Admin Panel</span>
                </div>
            </a>
            <div class="lg:hidden flex items-center gap-2">
                <a href="/" class="text-xs px-3 py-2 min-h-[38px] inline-flex items-center rounded-lg bg-zinc-900 text-amber-400 border border-zinc-700">
                    Storefront
                </a>
                <form action="/logout" method="POST" class="inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="text-xs px-3 py-2 min-h-[38px] rounded-lg bg-zinc-800 text-gray-200 hover:bg-red-950">
                        Logout
                    </button>
                </form>
            </div>
        </div>

        <nav class="p-3 flex lg:flex-col gap-1.5 overflow-x-auto" aria-label="Admin Navigation">
            <?php foreach ($adminNav as $item): ?>
                <?php $active = $current === $item['href']; ?>
                <a href="<?= e($item['href']) ?>"
                   class="whitespace-nowrap px-4 py-2.5 min-h-[42px] inline-flex items-center rounded-xl text-sm font-medium transition-colors <?= $active ? 'bg-amber-400 text-black font-bold underline underline-offset-4' : 'text-gray-300 hover:bg-zinc-900 hover:text-amber-400' ?>"
                   <?= $active ? 'aria-current="page"' : '' ?>>
                    <?= e($item['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="mt-auto p-4 border-t border-zinc-800 hidden lg:block space-y-3">
            <?php if ($adminUser !== null): ?>
                <div class="text-xs text-gray-400">
                    Signed in as
                    <div class="text-white font-semibold truncate"><?= e($adminUser['fullname']) ?></div>
                </div>
            <?php endif; ?>
            <a href="/" class="block w-full text-center px-4 py-2.5 rounded-xl bg-zinc-900 hover:bg-zinc-800 text-amber-400 text-xs font-semibold border border-zinc-700 transition-colors">
                View Public Site
            </a>
            <form action="/logout" method="POST">
                <?= csrf_field() ?>
                <button type="submit" class="w-full px-4 py-2.5 rounded-xl bg-zinc-800 hover:bg-red-950 hover:text-red-200 text-gray-200 text-xs font-semibold transition-colors">
                    Logout
                </button>
            </form>
        </div>
    </aside>

    <div class="flex-1 flex flex-col min-w-0">
        <?php require __DIR__ . '/partials/flash.php'; ?>
        <main id="main-content" tabindex="-1" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 focus:outline-none">
            <?= $content ?? '' ?>
        </main>
    </div>

    <script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>
