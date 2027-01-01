<?php
use App\Core\Database;

$mode = $mode ?? 'admin';
$admin = auth_admin();
$client = auth_client();
$expiring = [];
if ($mode === 'admin') {
    try {
        $expiring = Database::all(
            "SELECT h.`username`, h.`primary_domain`, h.`expiry_date`, s.`name` AS server_name
             FROM `sky_hostings` h LEFT JOIN `sky_servers` s ON s.`id` = h.`server_id`
             WHERE h.`status` IN ('active','suspended') AND h.`expiry_date` IS NOT NULL
               AND h.`expiry_date` >= ? AND h.`expiry_date` <= ?
             ORDER BY h.`expiry_date` ASC LIMIT 4",
            [date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))]
        );
    } catch (Throwable) {
    }
}
?>
<header class="topbar">
    <div class="topbar-left">
        <button type="button" class="icon-btn sidebar-toggle" data-sidebar-toggle aria-label="打开菜单"><?= icon('menu', 19) ?></button>
        <div>
            <div class="topbar-title"><?= e($pageTitle ?? '') ?></div>
            <div class="topbar-context"><?= $mode === 'admin' ? '管理后台' : '客户面板' ?></div>
        </div>
    </div>

    <div class="topbar-right">
        <button type="button" class="topbar-shortcut" data-command-open aria-label="<?= t('appearance.command') ?>" title="<?= t('appearance.command') ?> (Ctrl/⌘ + K)">
            <?= icon('search', 15) ?><span><?= t('appearance.command') ?></span><kbd>Ctrl K</kbd>
        </button>
        <?php if ($mode === 'admin'): ?>
            <form class="topbar-search" action="<?= url('/admin/hostings') ?>" method="get">
                <?= icon('search', 16) ?>
                <input type="search" name="q" placeholder="搜索主机、域名…" value="<?= e($_GET['q'] ?? '') ?>">
            </form>
            <div class="dropdown">
                <button type="button" class="icon-btn" data-dropdown aria-label="到期提醒">
                    <?= icon('bell', 19) ?>
                    <?php if ($expiring !== []): ?><span class="dot"></span><?php endif; ?>
                </button>
                <div class="dropdown-menu" style="width: 300px;">
                    <div class="dropdown-head">
                        <strong>即将到期的主机</strong>
                        <span>未来 7 天内到期</span>
                    </div>
                    <?php if ($expiring === []): ?>
                        <div style="padding: 14px 10px; font-size: 12px; color: var(--muted);">暂无即将到期的主机</div>
                    <?php else: ?>
                        <?php foreach ($expiring as $item): ?>
                            <a class="dropdown-item" href="<?= url('/admin/hostings?q=' . rawurlencode($item['username'])) ?>">
                                <span class="stat-icon cyan" style="width: 30px; height: 30px; border-radius: 8px;"><?= icon('clock', 15) ?></span>
                                <span style="min-width:0;">
                                    <span class="truncate" style="display:block; font-weight:600;"><?= e($item['primary_domain'] ?: $item['username']) ?></span>
                                    <span style="font-size:11px; color:var(--muted);"><?= e($item['expiry_date']) ?> · <?= e(expiry_text($item['expiry_date'])) ?></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                        <div class="dropdown-divider"></div>
                        <a class="dropdown-item" href="<?= url('/admin/hostings?expiring=7') ?>">查看全部 <?= icon('chevron-right', 13) ?></a>
                    <?php endif; ?>
                </div>
            </div>
            <a class="btn btn-primary btn-sm" href="<?= url('/admin/hostings/create') ?>"><?= icon('plus', 15) ?> 开通主机</a>
        <?php endif; ?>

        <?php \App\Core\View::partial('partials/lang-switch'); ?>

        <button type="button" class="icon-btn" data-modal-open="#appearance-modal" aria-label="<?= t('appearance.title') ?>" title="<?= t('appearance.title') ?>">
            <?= icon('palette', 19) ?>
        </button>

        <button type="button" class="icon-btn" data-theme-toggle aria-label="切换主题">
            <span class="theme-icon theme-icon-moon"><?= icon('moon', 19) ?></span>
            <span class="theme-icon theme-icon-sun"><?= icon('sun', 19) ?></span>
        </button>

        <div class="dropdown">
            <?php if ($mode === 'admin'): ?>
                <button type="button" class="btn btn-ghost btn-sm" data-dropdown style="height:38px;">
                    <span class="avatar avatar-sm"><?= e(initials($admin['name'] ?: $admin['username'])) ?></span>
                    <span class="truncate" style="max-width:120px;"><?= e($admin['name'] ?: $admin['username']) ?></span>
                    <?= icon('chevron-down', 14) ?>
                </button>
                <div class="dropdown-menu">
                    <div class="dropdown-head">
                        <strong><?= e($admin['name'] ?: $admin['username']) ?></strong>
                        <span><?= e($admin['email'] ?: '系统管理员') ?></span>
                    </div>
                    <a class="dropdown-item" href="<?= url('/admin/settings') ?>"><?= icon('settings', 15) ?> 系统设置</a>
                    <a class="dropdown-item" href="<?= url('/admin/integration') ?>"><?= icon('key', 15) ?> 对接文档</a>
                    <a class="dropdown-item" href="<?= url('/admin/update') ?>"><?= icon('download', 15) ?> <?= t('nav.update') ?></a>
                    <div class="dropdown-divider"></div>
                    <form action="<?= url('/logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="dropdown-item is-danger" type="submit" style="width:100%; border:0; background:none; text-align:left;"><?= icon('logout', 15) ?> 退出登录</button>
                    </form>
                </div>
            <?php else: ?>
                <button type="button" class="btn btn-ghost btn-sm" data-dropdown style="height:38px;">
                    <span class="avatar avatar-sm"><?= e(initials($client['name'] ?: $client['username'])) ?></span>
                    <span class="truncate" style="max-width:120px;"><?= e($client['name'] ?: $client['username']) ?></span>
                    <?= icon('chevron-down', 14) ?>
                </button>
                <div class="dropdown-menu">
                    <div class="dropdown-head">
                        <strong><?= e($client['name'] ?: $client['username']) ?></strong>
                        <span><?= e($client['email'] ?: '客户账号') ?></span>
                    </div>
                    <a class="dropdown-item" href="<?= url('/user/account') ?>"><?= icon('user', 15) ?> 账户设置</a>
                    <a class="dropdown-item" href="<?= url('/user') ?>"><?= icon('home', 15) ?> 控制台</a>
                    <div class="dropdown-divider"></div>
                    <form action="<?= url('/logout') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="dropdown-item is-danger" type="submit" style="width:100%; border:0; background:none; text-align:left;"><?= icon('logout', 15) ?> 退出登录</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</header>
