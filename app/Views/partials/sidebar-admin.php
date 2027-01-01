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
        'label' => t('nav.group.workspace'),
        'items' => [
            ['key' => 'dashboard', 'label' => t('nav.dashboard'), 'icon' => 'dashboard', 'url' => '/admin'],
        ],
    ],
    [
        'label' => t('nav.group.business'),
        'items' => [
            ['key' => 'hostings', 'label' => t('nav.hostings'), 'icon' => 'hosting', 'url' => '/admin/hostings'],
            ['key' => 'clients', 'label' => t('nav.clients'), 'icon' => 'users', 'url' => '/admin/clients'],
            ['key' => 'plans', 'label' => t('nav.plans'), 'icon' => 'package', 'url' => '/admin/plans'],
        ],
    ],
    [
        'label' => t('nav.group.infra'),
        'items' => [
            ['key' => 'servers', 'label' => t('nav.servers'), 'icon' => 'server', 'url' => '/admin/servers'],
            ['key' => 'monitor', 'label' => t('nav.monitor'), 'icon' => 'activity', 'url' => '/admin/monitor', 'badge' => $expiringCount > 0 ? $expiringCount : null],
            ['key' => 'services', 'label' => t('nav.services'), 'icon' => 'wifi', 'url' => '/admin/services'],
        ],
    ],
    [
        'label' => t('nav.group.system'),
        'items' => [
            ['key' => 'integration', 'label' => t('nav.integration'), 'icon' => 'key', 'url' => '/admin/integration'],
            ['key' => 'logs', 'label' => t('nav.logs'), 'icon' => 'logs', 'url' => '/admin/logs'],
            ['key' => 'settings', 'label' => t('nav.settings'), 'icon' => 'settings', 'url' => '/admin/settings'],
            ['key' => 'update', 'label' => t('nav.update'), 'icon' => 'download', 'url' => '/admin/update'],
        ],
    ],
];
?>
<aside class="sidebar">
    <a class="sidebar-brand" href="<?= url('/admin') ?>">
        <span class="brand-mark"><?= icon('layers', 22) ?></span>
        <span class="brand-text">
            <span class="brand-name"><?= e(setting('site_name', t('brand.name'))) ?></span>
            <span class="brand-sub"><?= t('brand.sub') ?></span>
        </span>
    </a>

    <div class="nav-scroll">
        <?php foreach ($groups as $group): ?>
            <div class="nav-group">
                <div class="nav-label"><?= is_string($group['label']) && str_starts_with($group['label'], 't(') ? e($group['label']) : e($group['label']) ?></div>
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
                <span class="sidebar-user-role"><?= t('role.admin') ?></span>
            </span>
            <span style="margin-left:auto; color: var(--sidebar-muted);"><?= icon('settings', 15) ?></span>
        </a>
    </div>
</aside>
