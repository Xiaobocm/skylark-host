<?php
$hosting = $currentHosting;
$param = '&hosting=' . $hosting['id'];
$parentLink = url('/user/files?path=' . rawurlencode($parentPath) . $param);
?>
<div class="panel">
    <div class="fm-toolbar">
        <a class="btn btn-ghost btn-sm" href="<?= e($parentLink) ?>"><?= icon('chevron-left', 14) ?> 返回目录</a>
        <div class="fm-breadcrumb"><span class="mono"><?= e($filePath) ?></span></div>
        <span class="badge badge-neutral"><?= e(pathinfo($fileName, PATHINFO_EXTENSION) ?: '文件') ?></span>
    </div>
    <?php if ($error !== ''): ?>
        <div style="padding: 18px 20px 0;"><div class="alert alert-danger" style="margin-bottom:0;"><?= icon('alert', 15) ?><span><?= e($error) ?></span></div></div>
    <?php endif; ?>
    <form action="<?= url('/user/files/save') ?>" method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
        <input type="hidden" name="path" value="<?= e($filePath) ?>">
        <div class="panel-body" style="padding:18px 20px;">
            <textarea class="textarea code" name="content" style="min-height:520px; font-family: var(--font-mono); font-size:13px; line-height:1.75;" spellcheck="false"><?= e($content) ?></textarea>
        </div>
        <div class="panel-foot" style="display:flex; align-items:center; gap:10px;">
            <button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> 保存文件</button>
            <a class="btn btn-ghost" href="<?= e($parentLink) ?>">取消</a>
            <span class="right text-xs muted"><?= e($fileName) ?> · <?= e(number_format(strlen($content) / 1024, 1)) ?> KB</span>
        </div>
    </form>
</div>
<script>
    (function () {
        const editor = document.querySelector('textarea[name="content"]');
        if (!editor) return;
        editor.addEventListener('keydown', function (event) {
            if (event.key === 'Tab') {
                event.preventDefault();
                const start = this.selectionStart;
                const end = this.selectionEnd;
                this.value = this.value.substring(0, start) + '    ' + this.value.substring(end);
                this.selectionStart = this.selectionEnd = start + 4;
            }
        });
    })();
</script>
