<?php
$hosting = $currentHosting;
$param = '&hosting=' . $hosting['id'];
$link = static fn (string $p): string => url('/user/files?path=' . rawurlencode($p) . $param);
$iconClass = static function (array $item): string {
    if ($item['is_dir']) return 'dir';
    $ext = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
    if ($ext === 'php') return 'php';
    if (in_array($ext, ['zip', 'gz', 'tar', 'rar', '7z'], true)) return 'zip';
    if (in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'ico'], true)) return 'img';
    if (in_array($ext, ['txt', 'md', 'html', 'htm', 'css', 'js', 'json', 'xml', 'conf', 'ini'], true)) return 'txt';
    return '';
};
$fileIcon = static function (array $item) use ($iconClass): string {
    if ($item['is_dir']) return 'folder';
    $ext = strtolower(pathinfo($item['name'], PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'], true) ? 'image' : 'file-text';
};
?>
<?php if (!empty($error)): ?>
    <div class="alert alert-danger"><?= icon('alert', 15) ?><span><?= e($error) ?></span></div>
<?php endif; ?>

<div class="panel">
    <div class="fm-toolbar">
        <a class="btn btn-ghost btn-sm" href="<?= $parentPath ? e($link($parentPath)) : e($link($basePath)) ?>"><?= icon('chevron-left', 14) ?> 上一级</a>
        <div class="fm-breadcrumb">
            <?php foreach ($breadcrumbs as $index => $crumb): ?>
                <?php if ($index > 0): ?><span style="opacity:.4;">/</span><?php endif; ?>
                <a href="<?= e($link($crumb['path'])) ?>"><?= e($crumb['name']) ?></a>
            <?php endforeach; ?>
        </div>
        <form class="flex gap-6" method="get" action="<?= url('/user/files') ?>" style="margin:0;">
            <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
            <input type="hidden" name="path" value="<?= e($path) ?>">
            <div class="search-field" style="max-width:200px;">
                <?= icon('search', 15) ?>
                <input class="input" type="search" name="q" value="<?= e($search) ?>" placeholder="搜索文件…" style="height:32px;">
            </div>
        </form>
        <div class="flex gap-6">
            <button class="btn btn-ghost btn-sm" type="button" data-modal-open="#create-modal"><?= icon('plus', 14) ?> 新建</button>
            <button class="btn btn-primary btn-sm" type="button" data-modal-open="#upload-modal"><?= icon('upload', 14) ?> 上传</button>
        </div>
    </div>
    <div class="table-wrap">
        <table class="table file-table">
            <thead><tr><th>名称</th><th>大小</th><th>修改时间</th><th>权限</th><th>所有者</th><th></th></tr></thead>
            <tbody>
            <?php if ($items === []): ?>
                <tr><td colspan="6">
                    <div class="empty" style="padding:44px 20px;">
                        <div class="empty-icon" style="width:48px;height:48px;"><?= icon('folder', 22) ?></div>
                        <div class="empty-title">目录为空</div>
                        <div class="empty-sub">上传文件或新建目录开始搭建网站</div>
                        <button class="btn btn-primary btn-sm" type="button" data-modal-open="#upload-modal"><?= icon('upload', 14) ?> 上传文件</button>
                    </div>
                </td></tr>
            <?php else: ?>
                <?php foreach ($items as $item): ?>
                    <?php $fullPath = rtrim($path, '/') . '/' . $item['name']; ?>
                    <tr>
                        <td>
                            <div class="file-name">
                                <span class="file-icon <?= e($iconClass($item)) ?>"><?= icon($fileIcon($item), 16) ?></span>
                                <?php if ($item['is_dir']): ?>
                                    <a href="<?= e($link($fullPath)) ?>"><?= e($item['name']) ?></a>
                                <?php else: ?>
                                    <span><?= e($item['name']) ?></span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="text-xs muted"><?= $item['is_dir'] ? '—' : e(format_bytes($item['size'])) ?></td>
                        <td class="text-xs muted"><?= $item['mtime'] ? e(date('Y-m-d H:i', $item['mtime'])) : '—' ?></td>
                        <td class="text-xs muted mono"><?= e($item['chmod'] ?: '—') ?></td>
                        <td class="text-xs muted"><?= e($item['user'] ?: '—') ?></td>
                        <td>
                            <div class="table-actions">
                                <?php if (!$item['is_dir']): ?>
                                    <a class="btn btn-ghost btn-xs" href="<?= url('/user/files/edit?path=' . rawurlencode($fullPath) . $param) ?>" title="编辑"><?= icon('edit', 13) ?></a>
                                    <a class="btn btn-ghost btn-xs" href="<?= url('/user/files/download?path=' . rawurlencode($fullPath) . $param) ?>" title="下载"><?= icon('download', 13) ?></a>
                                <?php endif; ?>
                                <button class="btn btn-ghost btn-xs" type="button" title="重命名" data-rename="<?= e($item['name']) ?>"><?= icon('edit', 13) ?></button>
                                <form action="<?= url('/user/files/compress') ?>" method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
                                    <input type="hidden" name="path" value="<?= e($path) ?>">
                                    <input type="hidden" name="name" value="<?= e($item['name']) ?>">
                                    <button class="btn btn-ghost btn-xs" type="submit" title="压缩"><?= icon('archive', 13) ?></button>
                                </form>
                                <?php if (!$item['is_dir'] && str_ends_with(strtolower($item['name']), '.zip')): ?>
                                    <form action="<?= url('/user/files/unzip') ?>" method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
                                        <input type="hidden" name="path" value="<?= e($path) ?>">
                                        <input type="hidden" name="name" value="<?= e($item['name']) ?>">
                                        <button class="btn btn-ghost btn-xs" type="submit" title="解压"><?= icon('package', 13) ?></button>
                                    </form>
                                <?php endif; ?>
                                <form action="<?= url('/user/files/delete') ?>" method="post" data-confirm="确定删除「<?= e($item['name']) ?>」吗？此操作不可恢复。" data-confirm-title="删除文件">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
                                    <input type="hidden" name="path" value="<?= e($path) ?>">
                                    <input type="hidden" name="name" value="<?= e($item['name']) ?>">
                                    <input type="hidden" name="kind" value="<?= $item['is_dir'] ? 'dir' : 'file' ?>">
                                    <button class="btn btn-danger-soft btn-xs" type="submit" title="删除"><?= icon('trash', 13) ?></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal" id="create-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-head"><div><div class="modal-title">新建文件 / 目录</div><div class="modal-sub">位置：<?= e($path) ?></div></div><button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button></div>
        <form action="<?= url('/user/files/create') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
            <input type="hidden" name="path" value="<?= e($path) ?>">
            <div class="form-field" style="margin-bottom:14px;">
                <label class="label" for="create-kind">类型</label>
                <select class="select" id="create-kind" name="kind">
                    <option value="file">文件</option>
                    <option value="dir">目录</option>
                </select>
            </div>
            <div class="form-field">
                <label class="label" for="create-name">名称</label>
                <input class="input" type="text" id="create-name" name="name" placeholder="例如 index.php" required>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">创建</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="upload-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:500px;">
        <div class="modal-head"><div><div class="modal-title">上传文件</div><div class="modal-sub">上传到 <?= e($path) ?></div></div><button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button></div>
        <form action="<?= url('/user/files/upload') ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
            <input type="hidden" name="path" value="<?= e($path) ?>">
            <label class="dropzone">
                <input type="file" name="file" required>
                <div class="dropzone-icon"><?= icon('upload', 22) ?></div>
                <div style="font-weight:600; color:var(--ink-2);" data-file-label>点击选择或拖拽文件到此处</div>
                <div class="text-xs muted" style="margin-top:5px;">单个文件最大 200MB</div>
            </label>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">开始上传</button>
            </div>
        </form>
    </div>
</div>

<div class="modal" id="rename-modal">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width:440px;">
        <div class="modal-head"><div><div class="modal-title">重命名</div><div class="modal-sub" id="rename-display">—</div></div><button class="modal-close" type="button" data-modal-close><?= icon('x', 16) ?></button></div>
        <form action="<?= url('/user/files/rename') ?>" method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="hosting" value="<?= (int) $hosting['id'] ?>">
            <input type="hidden" name="path" value="<?= e($path) ?>">
            <input type="hidden" name="old_name" id="rename-old">
            <div class="form-field">
                <label class="label" for="rename-new">新名称</label>
                <input class="input" type="text" id="rename-new" name="new_name" required>
            </div>
            <div class="modal-foot">
                <button class="btn btn-ghost" type="button" data-modal-close>取消</button>
                <button class="btn btn-primary" type="submit">保存</button>
            </div>
        </form>
    </div>
</div>

<script>
    (function () {
        document.querySelectorAll('[data-rename]').forEach(function (button) {
            button.addEventListener('click', function () {
                const name = this.getAttribute('data-rename');
                document.getElementById('rename-old').value = name;
                document.getElementById('rename-new').value = name;
                document.getElementById('rename-display').textContent = name;
                if (window.SkyModal) window.SkyModal.open('#rename-modal');
            });
        });
    })();
</script>
