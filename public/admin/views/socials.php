<?php
// Loopix Client admin -- social links.
if (!defined('LOOPIX')) { http_response_code(403); exit('Forbidden'); }
$csrf = csrf_token();
$iconLabels = ['telegram' => 'Telegram', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'discord' => 'Discord', 'tiktok' => 'TikTok', 'website' => 'Website', 'custom' => 'Custom'];
$iconOpts = function (string $sel) use ($iconLabels, $iconChoices): string {
    $out = '';
    foreach ($iconChoices as $ic) {
        $out .= '<option value="' . h($ic) . '"' . ($ic === $sel ? ' selected' : '') . '>' . h($iconLabels[$ic] ?? ucfirst($ic)) . '</option>';
    }
    return $out;
};
$firstThree = [];
foreach ($socials as $s) {
    if (!empty($s['enabled'])) {
        $firstThree[] = $s['label'];
        if (count($firstThree) >= 3) break;
    }
}
?>
<div class="alert info">
    <?= icon('info', 18) ?>
    <div class="alert-body">
        <div class="alert-title">Where these links appear</div>
        <div>Enabled links are published in <code>/api/config.php</code>. The loader shows the first <b>3 enabled</b> links in the in-game <b>Profile</b> tab. If the server is unreachable, the loader falls back to its built-in defaults.</div>
    </div>
</div>

<form method="post" action="<?= h($self) ?>" id="socialForm">
    <input type="hidden" name="act" value="save_socials">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <div class="card">
        <div class="card-h">
            <div>
                <div class="card-title"><?= icon('link', 16) ?> Social links</div>
                <div class="card-sub">Shown in-game (first 3 enabled): <span id="socialPreview"><?= $firstThree ? h(implode(' · ', $firstThree)) : 'none' ?></span></div>
            </div>
            <button type="button" class="btn ghost sm" id="addSocial"><?= icon('plus', 15) ?> Add link</button>
        </div>
        <div class="sgrid-head">
            <span>Icon</span><span>Label</span><span>Handle</span><span>URL</span><span class="sr">Controls</span>
        </div>
        <div id="socialRows" class="socials" data-max="12">
            <?php foreach ($socials as $s): ?>
            <div class="srow">
                <select class="input" name="s_icon[]" aria-label="Icon"><?= $iconOpts((string)$s['icon']) ?></select>
                <input class="input" type="text" name="s_label[]" value="<?= h($s['label']) ?>" maxlength="32" placeholder="Label" aria-label="Label" required>
                <input class="input" type="text" name="s_handle[]" value="<?= h($s['handle']) ?>" maxlength="48" placeholder="@handle" aria-label="Handle">
                <input class="input" type="url" name="s_url[]" value="<?= h($s['url']) ?>" maxlength="240" placeholder="https://…" aria-label="URL" required>
                <div class="sctrl">
                    <label class="switch" title="Enabled"><input type="checkbox" class="js-en"<?= !empty($s['enabled']) ? ' checked' : '' ?>><span class="track"></span></label>
                    <input type="hidden" name="s_enabled[]" value="<?= !empty($s['enabled']) ? '1' : '0' ?>">
                    <button type="button" class="btn ghost icon sm" data-move="-1" title="Move up" aria-label="Move up"><?= icon('up', 14) ?></button>
                    <button type="button" class="btn ghost icon sm" data-move="1" title="Move down" aria-label="Move down"><?= icon('down', 14) ?></button>
                    <button type="button" class="btn ghost icon sm danger-t" data-remove title="Remove" aria-label="Remove"><?= icon('trash', 14) ?></button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div id="socialEmpty" class="empty"<?= $socials ? ' hidden' : '' ?>>No social links yet. Click "Add link" to create one.</div>
        <div class="form-actions mt-16">
            <button class="btn" type="submit"><?= icon('check', 16) ?> Save links</button>
            <span class="field-hint">Up to 12 links. Label and a valid http(s) URL are required.</span>
        </div>
    </div>
</form>

<form method="post" action="<?= h($self) ?>" class="mt-12" data-confirm="Reset social links to the built-in defaults?">
    <input type="hidden" name="act" value="reset_socials">
    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
    <button class="btn ghost sm" type="submit"><?= icon('refresh', 14) ?> Reset to defaults</button>
</form>

<template id="socialRowTpl">
    <div class="srow">
        <select class="input" name="s_icon[]" aria-label="Icon"><?= $iconOpts('custom') ?></select>
        <input class="input" type="text" name="s_label[]" value="" maxlength="32" placeholder="Label" aria-label="Label" required>
        <input class="input" type="text" name="s_handle[]" value="" maxlength="48" placeholder="@handle" aria-label="Handle">
        <input class="input" type="url" name="s_url[]" value="" maxlength="240" placeholder="https://…" aria-label="URL" required>
        <div class="sctrl">
            <label class="switch" title="Enabled"><input type="checkbox" class="js-en"><span class="track"></span></label>
            <input type="hidden" name="s_enabled[]" value="0">
            <button type="button" class="btn ghost icon sm" data-move="-1" title="Move up" aria-label="Move up"><?= icon('up', 14) ?></button>
            <button type="button" class="btn ghost icon sm" data-move="1" title="Move down" aria-label="Move down"><?= icon('down', 14) ?></button>
            <button type="button" class="btn ghost icon sm danger-t" data-remove title="Remove" aria-label="Remove"><?= icon('trash', 14) ?></button>
        </div>
    </div>
</template>
