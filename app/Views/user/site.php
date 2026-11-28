<?php
$hosting = $currentHosting;
$param = '?hosting=' . $hosting['id'];
?>
<?php if (!empty($warning)): ?>
    <div class="alert alert-warning"><?= icon('alert', 15) ?><span><?= e($warning) ?></span></div>
<?php endif; ?>

<div class="panel" style="margin-bottom:18px;">
    <div class="panel-body" style="padding:20px 22px;">
        <div class="flex items-center gap-16" style="flex-wrap:wrap;">
            <span class="stat-icon" style="width:46px;height:46px;border-radius:13px;"><?= icon('sliders', 21) ?></span>
            <div style="flex:1;">
                <div style="font-weight:700; font-size:16px;"><?= e($hosting['primary_domain']) ?></div>
                <div class="text-xs muted" style="margin-top:3px;">站点 <?= e($hosting['site_name']) ?> · 目录 <span class="mono"><?= e($sitePath) ?></span></div>
            </div>
            <?= status_dot($hosting['status']) ?>
            <a class="btn btn-ghost btn-sm" href="<?= url('/user/files' . $param) ?>"><?= icon('folder', 14) ?> 打开目录</a>
        </div>
    </div>
</div>

<div class="grid-2" style="align-items:start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy"><div class="panel-title">PHP 版本</div><div class="panel-sub">切换后立即生效，可能短暂中断 PHP 请求</div></div>
                <div class="panel-actions"><span class="badge badge-brand">当前 PHP <?= e($currentPhp) ?></span></div>
            </div>
            <form action="<?= url('/user/site/php' . $param) ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="flex gap-12 items-center" style="flex-wrap:wrap;">
                        <select class="select" name="php_version" style="max-width:220px;">
                            <?php foreach ($phpVersions as $version): ?>
                                <option value="<?= e($version) ?>" <?= (string) $currentPhp === (string) $version ? 'selected' : '' ?>>PHP <?= e($version) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="btn btn-primary" type="submit"><?= icon('check', 15) ?> 切换版本</button>
                    </div>
                    <div class="field-hint" style="margin-top:10px;">如果目标版本未安装，请在宝塔面板的「软件商店」中先安装对应 PHP 版本。</div>
                </div>
            </form>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">默认文档</div><div class="panel-sub">按顺序查找首页文件</div></div></div>
            <form action="<?= url('/user/site/index' . $param) ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-field">
                        <label class="label" for="index">默认文档列表</label>
                        <input class="input mono" type="text" id="index" name="index" data-no-float value="<?= e($indexFiles ?: 'index.php,index.html') ?>" placeholder="index.php,index.html">
                        <div class="field-hint">多个文件用英文逗号分隔，例如 <code>index.php,index.html,default.htm</code>。</div>
                    </div>
                </div>
                <div class="panel-foot"><button class="btn btn-soft btn-sm" type="submit">保存默认文档</button></div>
            </form>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">运行目录</div><div class="panel-sub">适用于 Laravel、ThinkPHP 等框架</div></div></div>
            <form action="<?= url('/user/site/runpath' . $param) ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-field">
                        <label class="label" for="run_path">站点运行目录</label>
                        <select class="select" id="run_path" name="run_path">
                            <option value="/" <?= $runPath === '/' ? 'selected' : '' ?>>站点根目录 /</option>
                            <option value="/public" <?= $runPath === '/public' ? 'selected' : '' ?>>/public（Laravel）</option>
                            <option value="/web" <?= $runPath === '/web' ? 'selected' : '' ?>>/web（部分框架）</option>
                            <option value="/public_html" <?= $runPath === '/public_html' ? 'selected' : '' ?>>/public_html</option>
                        </select>
                        <div class="field-hint">当前运行目录：<span class="mono"><?= e($runPath) ?></span>。切换后请确认入口文件存在于对应目录。</div>
                    </div>
                </div>
                <div class="panel-foot"><button class="btn btn-soft btn-sm" type="submit">保存运行目录</button></div>
            </form>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">伪静态规则</div><div class="panel-sub">可直接粘贴 Nginx 伪静态配置</div></div></div>
            <form action="<?= url('/user/site/rewrite' . $param) ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <?php if ($rewriteList !== []): ?>
                        <div class="flex gap-6" style="flex-wrap:wrap; margin-bottom:12px;">
                            <?php foreach ($rewriteList as $item): ?>
                                <?php $name = is_array($item) ? ($item['name'] ?? '') : $item; ?>
                                <?php if ($name !== ''): ?><span class="badge badge-neutral"><?= e($name) ?></span><?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <div class="form-field">
                        <label class="label" for="rewrite">规则内容</label>
                        <textarea class="textarea code" id="rewrite" name="rewrite" rows="12" spellcheck="false" placeholder="留空使用默认；例如 WordPress：&#10;location / {&#10;    try_files $uri $uri/ /index.php?$args;&#10;}"><?= e($currentRewrite) ?></textarea>
                    </div>
                </div>
                <div class="panel-foot"><button class="btn btn-primary btn-sm" type="submit"><?= icon('check', 15) ?> 保存伪静态</button></div>
            </form>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">站点信息</div></div></div>
            <div class="panel-body">
                <div class="detail-list" style="grid-template-columns:1fr;">
                    <div class="detail-item"><div class="label-text">站点名称</div><div class="value mono"><?= e($hosting['site_name']) ?></div></div>
                    <div class="detail-item"><div class="label-text">站点目录</div><div class="value mono" style="font-size:11.5px;"><?= e($sitePath) ?></div></div>
                    <div class="detail-item"><div class="label-text">主域名</div><div class="value"><?= e($hosting['primary_domain']) ?></div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">PHP 版本</div><div class="value">PHP <?= e($currentPhp) ?></div></div>
                </div>
            </div>
        </div>
    </div>
</div>
