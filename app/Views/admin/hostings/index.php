<?php
$statusOptions = ['' => '全部状态', 'active' => '运行中', 'suspended' => '已暂停'];
?>
<div class="panel">
    <form class="filter-bar" method="get" action="<?= url('/admin/hostings') ?>">
        <div class="search-field">
            <?= icon('search', 16) ?>
            <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="搜索主机账号、站点或域名…">
        </div>
        <select class="select" name="status" data-auto-submit>
            <?php foreach ($statusOptions as $key => $label): ?>
                <option value="<?= e($key) ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="server_id" data-auto-submit>
            <option value="">全部节点</option>
            <?php foreach ($servers as $server): ?>
                <option value="<?= (int) $server['id'] ?>" <?= (string) $filters['server_id'] === (string) $server['id'] ? 'selected' : '' ?>><?= e($server['name']) ?></option>
            <?php endforeach; ?>
        </select>
        <select class="select" name="expiring" data-auto-submit>
            <option value="">全部到期时间</option>
            <option value="7" <?= $filters['expiring'] === '7' ? 'selected' : '' ?>>7 天内到期</option>
            <option value="30" <?= $filters['expiring'] === '30' ? 'selected' : '' ?>>30 天内到期</option>
        </select>
        <button class="btn btn-ghost" type="submit"><?= icon('filter', 15) ?> 筛选</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead>
            <tr>
                <th>主机 / 站点</th>
                <th>客户</th>
                <th>节点</th>
                <th>资源用量</th>
                <th>到期时间</th>
                <th>状态</th>
                <th></th>
            </tr>
            </thead>
            <tbody>
            <?php if ($hostings === []): ?>
                <tr><td colspan="7">
                    <div class="empty" style="padding:50px 20px;">
                        <div class="empty-icon"><?= icon('hosting', 24) ?></div>
                        <div class="empty-title">没有找到符合条件的主机</div>
                        <div class="empty-sub">试着调整筛选条件，或直接开通一台新主机</div>
                        <a class="btn btn-primary" href="<?= url('/admin/hostings/create') ?>"><?= icon('plus', 16) ?> 开通主机</a>
                    </div>
                </td></tr>
            <?php else: ?>
                <?php foreach ($hostings as $item): ?>
                    <?php
                    $webPct = percent($item['web_used'], $item['web_mb']);
                    $trafficPct = percent($item['traffic_used'], ((float) $item['traffic_gb']) * 1024);
                    $isExpired = $item['expiry_date'] !== null && $item['expiry_date'] < date('Y-m-d');
                    ?>
                    <tr>
                        <td>
                            <div class="cell-main"><a href="<?= url('/admin/hostings/' . $item['id']) ?>" style="color:var(--ink);"><?= e($item['primary_domain'] ?: $item['username']) ?></a></div>
                            <div class="cell-sub mono"><?= e($item['username']) ?> · <?= e($item['site_name']) ?></div>
                        </td>
                        <td>
                            <div class="cell-main" style="font-weight:500;"><?= e($item['client_username']) ?></div>
                            <div class="cell-sub"><?= e($item['client_name'] ?: '—') ?></div>
                        </td>
                        <td><span class="badge badge-neutral"><?= e($item['server_name'] ?: '—') ?></span></td>
                        <td>
                            <div class="meter">
                                <div class="meter-bar <?= $webPct >= 90 ? 'is-danger' : ($webPct >= 70 ? 'is-warning' : '') ?>"><span style="width:<?= round($webPct) ?>%"></span></div>
                                <span class="meter-text"><?= e(format_mb($item['web_used'])) ?> / <?= e(format_mb($item['web_mb'])) ?></span>
                            </div>
                            <div class="cell-sub">流量 <?= e(format_mb($item['traffic_used'])) ?> / <?= (int) $item['traffic_gb'] ?> GB</div>
                        </td>
                        <td>
                            <div class="cell-main" style="font-weight:500;"><?= e($item['expiry_date'] ?: '永久') ?></div>
                            <div class="cell-sub <?= $isExpired ? 'text-danger' : '' ?>"><?= e(expiry_text($item['expiry_date'])) ?></div>
                        </td>
                        <td><?= status_dot($item['status']) ?></td>
                        <td>
                            <div class="table-actions">
                                <a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings/' . $item['id']) ?>">管理</a>
                                <?php if ($item['status'] === 'active'): ?>
                                    <form action="<?= url('/admin/hostings/' . $item['id'] . '/suspend') ?>" method="post" data-confirm="确定暂停主机「<?= e($item['username']) ?>」吗？网站与 FTP 将停止访问。" data-confirm-title="暂停主机">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-ghost btn-sm" type="submit" title="暂停"><?= icon('pause', 14) ?></button>
                                    </form>
                                <?php else: ?>
                                    <form action="<?= url('/admin/hostings/' . $item['id'] . '/unsuspend') ?>" method="post" data-confirm="确定恢复主机「<?= e($item['username']) ?>」吗？" data-confirm-title="恢复主机" data-confirm-style="primary" data-confirm-button="恢复运行">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-success-soft btn-sm" type="submit" title="恢复"><?= icon('play', 14) ?></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pager($pagination) ?>
</div>
