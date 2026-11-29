<?php
use App\Core\Database;

$admin = auth_admin();
$expiringCount = 0;
try {
    $expiringCount = (int) Database::value(
        "SELECT COUNT(*) FROM `sky_hostings` WHERE `status` IN ('active','suspended') AND `expiry_date` IS NOT NULL AND `expiry_date` >= ? AND `expiry_date` <= ?",
        [date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]
    );
} catch (Throwable) {
}
$groups = [
    [
        'label' => '工作台',
        'items' => [
            ['key' => 'dashboard', 'label' => '仪表盘', 'icon' => 'dashboard', 'url' => '/admin'],
        ],
    ],
    [
        'label' => '业务',
        'items' => [
            ['key' => 'hostings', 'label' => '主机管理', 'icon' => 'hosting', 'url' => '/admin/hostings'],
            ['key' => 'clients', 'label' => '客户管理', 'icon' => 'users', 'url' => '/admin/clients'],
            ['key' => 'plans', 'label' => '套餐管理', 'icon' => 'package', 'url' => '/admin/plans'],
        ],
    ],
    [
        'label' => '基础设施',
        'items' => [
            ['key' => 'servers', 'label' => '宝塔节点', 'icon' => 'server', 'url' => '/admin/servers'],
            ['key' => 'monitor', 'label' => '监控与任务', 'icon' => 'activity', 'url' => '/admin/monitor', 'badge' => $expiringCount > 0 ? $expiringCount : null],
        ],
    ],
    [
        'label' => '系统',
        'items' => [
            ['key' => 'integration', 'label' => '对接文档', 'icon' => 'key', 'url' => '/admin/integration'],
            ['key' => 'logs', 'label' => '操作日志', 'icon' => 'logs', 'url' => '/admin/logs'],
            ['key' => 'settings', 'label' => '系统设置', 'icon' => 'settings', 'url' => '/admin/settings'],
        ],
    ],
];
?>
<aside class="sidebar">
    <a class="sidebar-brand" href="<?= url('/admin') ?>">
        <span class="brand-mark"><?= icon('layers', 22) ?></span>
        <span class="brand-text">
            <span class="brand-name"><?= e(setting('site_name', 'SkyLark')) ?></span>
            <span class="brand-sub">Host Control</span>
        </span>
    </a>

    <div class="nav-scroll">
        <?php foreach ($groups as $group): ?>
            <div class="nav-group">
                <div class="nav-label"><?= e($group['label']) ?></div>
                <?php foreach ($group['items'] as $item): ?>
                    <a class="nav-link <?= ($activeNav ?? '') === $item['key'] ? 'is-active' : '' ?>" href="<?= url($item['url']) ?>">
                        <?= icon($item['icon'], 18) ?>
                        <span><?= e($item['label']) ?></span>
                        <?php if (!empty($item['badge'])): ?><span class="nav-badge"><?= (int) $item['badge'] ?></span><?php endif; ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="sidebar-foot">
        <a class="sidebar-user" href="<?= url('/admin/settings') ?>">
            <span class="avatar"><?= e(initials($admin['name'] ?: $admin['username'])) ?></span>
            <span class="sidebar-user-meta">
                <span class="sidebar-user-name"><?= e($admin['name'] ?: $admin['username']) ?></span>
                <span class="sidebar-user-role">超级管理员</span>
            </span>
            <span style="margin-left:auto; color: var(--sidebar-muted);"><?= icon('settings', 15) ?></span>
        </a>
    </div>
</aside>
