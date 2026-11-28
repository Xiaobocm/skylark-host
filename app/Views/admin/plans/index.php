<?php
$cycleLabel = static fn (string $cycle): string => ['month' => '月', 'quarter' => '季', 'year' => '年'][$cycle] ?? '月';
?>
<?php if ($plans === []): ?>
    <div class="panel">
        <div class="empty" style="padding: 70px 24px;">
            <div class="empty-icon"><?= icon('package', 26) ?></div>
            <div class="empty-title">还没有创建套餐</div>
            <div class="empty-sub">套餐用于快速开通主机，并可作为销售页面展示的产品规格</div>
            <a class="btn btn-primary" href="<?= url('/admin/plans/create') ?>"><?= icon('plus', 16) ?> 新建套餐</a>
        </div>
    </div>
<?php else: ?>
    <div class="server-grid">
        <?php foreach ($plans as $plan): ?>
            <div class="server-card">
                <div class="server-card-head">
                    <span class="stat-icon violet" style="width:42px;height:42px;"><?= icon('package', 20) ?></span>
                    <div style="min-width:0;">
                        <div class="server-name truncate"><?= e($plan['name']) ?></div>
                        <div class="server-code"><?= e($plan['server_name'] ?: '通用套餐') ?></div>
                    </div>
                    <span class="badge <?= (int) $plan['status'] === 1 ? 'badge-success' : 'badge-neutral' ?>"><?= (int) $plan['status'] === 1 ? '在售' : '停用' ?></span>
                </div>
                <div style="display:flex; align-items:baseline; gap:5px; margin-bottom:14px;">
                    <span style="font-size:26px;font-weight:750;letter-spacing:-.04em;">¥<?= e(rtrim(rtrim(number_format((float) $plan['price'], 2, '.', ''), '0'), '.')) ?></span>
                    <span class="muted text-xs">/ <?= $cycleLabel($plan['cycle']) ?></span>
                    <?php if ($plan['description']): ?><span class="muted text-xs truncate" style="margin-left:auto; max-width:150px;"><?= e($plan['description']) ?></span><?php endif; ?>
                </div>
                <div class="form-grid" style="grid-template-columns:repeat(2,1fr); gap:8px; margin-bottom:14px;">
                    <?php foreach ([
                        ['网页空间', format_mb($plan['web_mb'])],
                        ['数据库', format_mb($plan['db_mb'])],
                        ['月流量', (int) $plan['traffic_gb'] . ' GB'],
                        ['域名数', (int) $plan['domain_limit'] === 0 ? '不限' : (int) $plan['domain_limit'] . ' 个'],
                        ['PHP', $plan['php_version'] ?: '节点默认'],
                        ['已售主机', (int) ($counts[$plan['id']] ?? 0) . ' 台'],
                    ] as $spec): ?>
                        <div class="server-metric"><span><?= e($spec[0]) ?></span><strong style="font-size:12.5px;"><?= e($spec[1]) ?></strong></div>
                    <?php endforeach; ?>
                </div>
                <?php if ($plan['features']): ?>
                    <div class="text-xs muted" style="line-height:1.9; margin-bottom:14px; white-space:pre-line;"><?= e($plan['features']) ?></div>
                <?php endif; ?>
                <div class="server-card-foot">
                    <a class="btn btn-ghost btn-sm" href="<?= url('/admin/plans/' . $plan['id'] . '/edit') ?>"><?= icon('edit', 14) ?> 编辑</a>
                    <a class="btn btn-soft btn-sm" href="<?= url('/admin/hostings/create?plan=' . $plan['id']) ?>"><?= icon('plus', 14) ?> 用此套餐开通</a>
                    <form action="<?= url('/admin/plans/' . $plan['id'] . '/delete') ?>" method="post" style="margin-left:auto;" data-confirm="确定删除套餐「<?= e($plan['name']) ?>」吗？若有主机正在使用将无法删除。" data-confirm-title="删除套餐">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger-soft btn-sm" type="submit"><?= icon('trash', 14) ?></button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
