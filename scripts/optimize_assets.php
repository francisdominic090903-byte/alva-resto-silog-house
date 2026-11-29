<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI access only.\n");
}

if (!function_exists('imagecreatefromwebp') || !function_exists('imagewebp') || !function_exists('imagescale')) {
    fwrite(STDERR, "Error: PHP GD WebP support is required. Run with: php -d extension=gd scripts/optimize_assets.php\n");
    exit(1);
}

$rootDir = dirname(__DIR__);
$legacyImagesDir = $rootDir . '/legacy_frontend/images';
$legacyMenuDir = $rootDir . '/legacy_frontend/menu images';
$destImagesDir = $rootDir . '/public/assets/images';
$destMenuDir = $rootDir . '/public/assets/menu';

foreach ([$destImagesDir, $destMenuDir] as $dir) {
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        fwrite(STDERR, "Error: Unable to create directory {$dir}\n");
        exit(1);
    }
}

/**
 * Resize and re-encode a WebP file into public/assets/, keeping source file strictly read-only.
 */
function optimizeWebp(string $sourcePath, string $destPath, int $maxWidth, int $quality): array
{
    if (!is_file($sourcePath)) {
        throw new RuntimeException("Missing source asset: {$sourcePath}");
    }

    $sourceBytes = (int) filesize($sourcePath);
    $image = @imagecreatefromwebp($sourcePath);
    if ($image === false) {
        throw new RuntimeException("Unable to decode WebP image: {$sourcePath}");
    }

    $width = imagesx($image);
    $height = imagesy($image);
    $targetImage = $image;

    if ($width > $maxWidth && $maxWidth > 0) {
        $newHeight = (int) round(($height * $maxWidth) / $width);
        $scaled = imagescale($image, $maxWidth, max(1, $newHeight), IMG_BICUBIC);
        if ($scaled !== false) {
            $targetImage = $scaled;
        }
    }

    imagepalettetotruecolor($targetImage);
    imagealphablending($targetImage, false);
    imagesavealpha($targetImage, true);

    $tmpPath = $destPath . '.tmp';
    if (!imagewebp($targetImage, $tmpPath, $quality)) {
        if ($targetImage !== $image) {
            imagedestroy($targetImage);
        }
        imagedestroy($image);
        throw new RuntimeException("Failed writing WebP output: {$destPath}");
    }

    if ($targetImage !== $image) {
        imagedestroy($targetImage);
    }
    imagedestroy($image);

    $outBytes = (int) filesize($tmpPath);
    if ($outBytes >= $sourceBytes && $width <= $maxWidth) {
        @unlink($tmpPath);
        if (!copy($sourcePath, $destPath)) {
            throw new RuntimeException("Failed copying smaller original asset: {$destPath}");
        }
        $finalBytes = $sourceBytes;
    } else {
        if (!rename($tmpPath, $destPath)) {
            @unlink($tmpPath);
            throw new RuntimeException("Failed moving optimized asset: {$destPath}");
        }
        $finalBytes = $outBytes;
    }

    return [
        'source_bytes' => $sourceBytes,
        'dest_bytes' => $finalBytes,
    ];
}

$brandTargets = [
    ['Alva Logo.webp', 'alva-logo.webp', 320, 85],
    ['alva BG.webp', 'alva-bg.webp', 1600, 82],
    ['Oldlogo.webp', 'old-logo.webp', 1400, 82],
    ['menu board.webp', 'menu-board.webp', 1400, 82],
];

for ($i = 1; $i <= 16; $i++) {
    $brandTargets[] = ["customer{$i}.webp", "customer-{$i}.webp", 900, 80];
}

$menuTargets = [
    ['Hotsilog.webp', 'hotsilog.webp', 900, 80],
    ['Cansilog.webp', 'cansilog.webp', 900, 80],
    ['Cornsilog.webp', 'cornsilog.webp', 900, 80],
    ['Loafsilog.webp', 'loafsilog.webp', 900, 80],
    ['Sisilog.webp', 'sisilog.webp', 900, 80],
    ['Tapsilog.webp', 'tapsilog.webp', 900, 80],
    ['Supersisig.webp', 'supersisig.webp', 900, 80],
    ['Inasal.webp', 'inasal.webp', 900, 80],
    ['Arroz.webp', 'arroz.webp', 900, 80],
    ['Pares.webp', 'pares.webp', 900, 80],
    ['Lomi.webp', 'lomi.webp', 900, 80],
    ['batchoy.webp', 'batchoy.webp', 900, 80],
    ['kare.webp', 'kare.webp', 900, 80],
    ['Burrito.webp', 'burrito.webp', 900, 80],
    ['burger.webp', 'burger.webp', 900, 80],
    ['seta.webp', 'seta.webp', 900, 80],
    ['setb.webp', 'setb.webp', 900, 80],
    ['setc.webp', 'setc.webp', 900, 80],
    ['setd.webp', 'setd.webp', 900, 80],
    ['sete.webp', 'sete.webp', 900, 80],
];

$totalSource = 0;
$totalDest = 0;
$count = 0;

foreach ($brandTargets as [$srcName, $destName, $maxW, $quality]) {
    $stats = optimizeWebp($legacyImagesDir . '/' . $srcName, $destImagesDir . '/' . $destName, $maxW, $quality);
    $totalSource += $stats['source_bytes'];
    $totalDest += $stats['dest_bytes'];
    $count++;
    printf("images/%-18s %7.1f KB -> %7.1f KB\n", $destName, $stats['source_bytes'] / 1024, $stats['dest_bytes'] / 1024);
}

foreach ($menuTargets as [$srcName, $destName, $maxW, $quality]) {
    $stats = optimizeWebp($legacyMenuDir . '/' . $srcName, $destMenuDir . '/' . $destName, $maxW, $quality);
    $totalSource += $stats['source_bytes'];
    $totalDest += $stats['dest_bytes'];
    $count++;
    printf("menu/%-20s %7.1f KB -> %7.1f KB\n", $destName, $stats['source_bytes'] / 1024, $stats['dest_bytes'] / 1024);
}

$savedPct = $totalSource > 0 ? (($totalSource - $totalDest) / $totalSource) * 100 : 0.0;
printf(
    "\nOptimized %d WebP assets: %.2f MB -> %.2f MB (saved %.1f%%)\n",
    $count,
    $totalSource / 1048576,
    $totalDest / 1048576,
    $savedPct
);
