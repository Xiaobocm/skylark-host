<?php
use App\Core\Session;

$flashes = Session::pullFlash();
if ($flashes === []) {
    return;
}
$icons = [
    'success' => '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 6.5"/></svg>',
    'error' => '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>',
    'warning' => '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 8v5M12 17h.01"/></svg>',
    'info' => '<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 11v6M12 7.5h.01"/></svg>',
];
?>
<div class="toast-stack">
    <?php foreach ($flashes as $type => $messages): ?>
        <?php foreach ((array) $messages as $message): ?>
            <div class="toast toast-<?= e($type) ?>">
                <span class="toast-icon"><?= $icons[$type] ?? $icons['info'] ?></span>
                <div class="toast-body"><?= e($message) ?></div>
                <button type="button" class="toast-close" aria-label="关闭">×</button>
            </div>
        <?php endforeach; ?>
    <?php endforeach; ?>
</div>
