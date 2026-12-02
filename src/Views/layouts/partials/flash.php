<?php

declare(strict_types=1);

$flashes = get_flashes();
if ($flashes === []) {
    return;
}

$modalPayload = [];
foreach ($flashes as $flash) {
    $type = (string) ($flash['type'] ?? 'info');
    if (!in_array($type, ['success', 'error', 'info'], true)) {
        $type = 'info';
    }
    $entry = [
        'type' => $type,
        'title' => flash_title($type, (string) ($flash['message'] ?? '')),
        'headline' => (string) ($flash['message'] ?? ''),
    ];
    if (isset($flash['action']) && is_array($flash['action'])) {
        $entry['action'] = $flash['action'];
    }
    $modalPayload[] = $entry;
}
$modalJson = json_encode($modalPayload, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<div id="alva-flash-data" hidden data-flashes="<?= e($modalJson === false ? '[]' : $modalJson) ?>"></div>
<noscript>
    <div class="max-w-screen-xl mx-auto px-4 sm:px-6 pt-4 space-y-3">
        <?php foreach ($flashes as $flash): ?>
            <p role="<?= ($flash['type'] ?? '') === 'error' ? 'alert' : 'status' ?>"
               class="px-4 py-3 rounded-2xl bg-[#14110F] text-[#FAF5EB] border border-amber-400/50 text-sm font-medium">
                <?= e((string) ($flash['message'] ?? '')) ?>
            </p>
        <?php endforeach; ?>
    </div>
</noscript>
