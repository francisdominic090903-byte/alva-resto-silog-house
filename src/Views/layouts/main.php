<?php

declare(strict_types=1);

$pageTitle = isset($title) && is_string($title) && $title !== ''
    ? $title . ' | Alva Resto Silog House'
    : 'Alva Resto Silog House | 8:00 AM – 10:00 PM Dining & Ordering';
$metaDescription = isset($description) && is_string($description) && $description !== ''
    ? $description
    : 'Order freshly cooked Filipino Silog meals, Unli Sisig, Pares, Batchoy, Kare-Kare, and 99ers Combos daily from 8:00 AM – 10:00 PM at Alva Resto Silog House in San Jose, Antique.';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($metaDescription) ?>">
    <link rel="icon" type="image/webp" href="/assets/images/alva-logo.webp">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://cdn.tailwindcss.com" crossorigin>
    <?php if (!empty($preloadImage) && is_string($preloadImage)): ?>
        <link rel="preload" as="image" href="<?= e($preloadImage) ?>" fetchpriority="high">
    <?php endif; ?>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        alva: {
                            black: '#000000',
                            amber: '#F59E0B',
                            cream: '#FAF5EB',
                            espresso: '#2C1A12'
                        }
                    },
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
<body class="bg-[#FAF5EB] text-[#2C1A12] min-h-screen flex flex-col antialiased">
    <?php require __DIR__ . '/partials/navbar.php'; ?>

    <div class="pt-[73px] flex-1 flex flex-col">
        <?php require __DIR__ . '/partials/flash.php'; ?>
        <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
            <?= $content ?? '' ?>
        </main>
    </div>

    <?php require __DIR__ . '/partials/footer.php'; ?>
    <script src="<?= e(asset_url('/assets/js/app.js')) ?>" defer></script>
</body>
</html>
