<?php
use App\Core\Database;

$client = auth_client();
$hosting = $currentHosting ?? null;
$hostings = $userHostings ?? [];
$activeHostingId = (int) ($activeHostingId ?? 0);
$planName = '虚拟主机';
$expiry = null;
if ($hosting !== null) {
    $expiry = $hosting['expiry_date'];
    try {
        $plan = !empty($hosting['plan_id']) ? \App\Models\Plan::find((int) $hosting['plan_id']) : null;
        if ($plan) {
            $planName = $plan['name'];
        }
    } catch (Throwable) {
    }
}
$navGroups = [
    [
        'label' => '概览',
        'items' => [
            ['key' => 'overview', 'label' => '控制台', 'icon' => 'home', 'url' => '/user'],
        ],
    ],
    [
        'label' => '站点管理',
        'items' => [
            ['key' => 'site', 'label' => '网站设置', 'icon' => 'sliders', 'url' => '/user/site'],
            ['key' => 'domains', 'label' => '域名管理', 'icon' => 'globe', 'url' => '/user/domains'],
            ['key' => 'ssl', 'label' => 'SSL 证书', 'icon' => 'shield', 'url' => '/user/ssl'],
        ],
    ],
    [
        'label' => '资源管理',
        'items' => [
            ['key' => 'files', 'label' => '文件管理', 'icon' => 'folder', 'url' => '/user/files'],
            ['key' => 'database', 'label' => '数据库', 'icon' => 'database', 'url' => '/user/database'],
            ['key' => 'ftp', 'label' => 'FTP 账户', 'icon' => 'cloud', 'url' => '/user/ftp'],
        ],
    ],
    [
        'label' => '其他',
        'items' => [
            ['key' => 'logs', 'label' => '访问日志', 'icon' => 'terminal', 'url' => '/user/logs'],
            ['key' => 'account', 'label' => '账户设置', 'icon' => 'user', 'url' => '/user/account'],
        ],
    ],
];
?>
<aside class="sidebar">
    <a class="sidebar-brand" href="<?= url('/user') ?>">
        <span class="brand-mark"><?= icon('layers', 22) ?></span>
        <span class="brand-text">
            <span class="brand-name"><?= e(setting('site_name', 'Skyline')) ?></span>
            <span class="brand-sub">Client Area</span>
        </span>
    </a>

    <?php if (count($hostings) > 1): ?>
        <div class="hosting-switch">
            <label>当前主机</label>
            <select class="hosting-select" onchange="window.location.href='<?= url(\App\Core\App::currentPath()) ?>?hosting=' + this.value">
                <?php foreach ($hostings as $item): ?>
                    <option value="<?= (int) $item['id'] ?>" <?= (int) $item['id'] === $activeHostingId ? 'selected' : '' ?>>
                        <?= e($item['primary_domain'] ?: $item['username']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
    <?php endif; ?>

    <div class="nav-scroll">
        <?php foreach ($navGroups as $group): ?>
            <div class="nav-group">
                <div class="nav-label"><?= e($group['label']) ?></div>
                <?php foreach ($group['items'] as $item): ?>
                    <?php
                    $href = $item['url'];
                    if ($hosting !== null && $href !== '/user' && $href !== '/user/account') {
                        $href .= '?hosting=' . (int) $hosting['id'];
                    }
                    ?>
                    <a class="nav-link <?= ($activeNav ?? '') === $item['key'] ? 'is-active' : '' ?>" href="<?= url($href) ?>">
                        <?= icon($item['icon'], 18) ?>
                        <span><?= e($item['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="sidebar-foot">
        <?php if ($hosting !== null): ?>
            <div class="plan-mini">
                <div class="plan-mini-label">当前套餐</div>
                <div class="plan-mini-value"><?= e($planName) ?></div>
                <div class="plan-mini-meta">
                    <span><?= e($hosting['primary_domain']) ?></span>
                    <span><?= e(expiry_text($expiry)) ?></span>
                </div>
            </div>
        <?php endif; ?>
        <a class="sidebar-user" href="<?= url('/user/account') ?>">
            <span class="avatar"><?= e(initials($client['name'] ?: $client['username'])) ?></span>
            <span class="sidebar-user-meta">
                <span class="sidebar-user-name"><?= e($client['name'] ?: $client['username']) ?></span>
                <span class="sidebar-user-role">客户账号</span>
            </span>
            <span style="margin-left:auto; color: var(--sidebar-muted);"><?= icon('user', 15) ?></span>
        </a>
    </div>
</aside>
