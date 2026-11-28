<?php
$status = $status ?? '';
?>
<div class="panel">
    <form class="filter-bar" method="get" action="<?= url('/admin/clients') ?>">
        <div class="search-field">
            <?= icon('search', 16) ?>
            <input class="input" type="search" name="q" value="<?= e($query) ?>" placeholder="搜索账号、名称或邮箱…">
        </div>
        <select class="select" name="status" data-auto-submit>
            <option value="">全部状态</option>
            <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>正常</option>
            <option value="disabled" <?= $status === 'disabled' ? 'selected' : '' ?>>已停用</option>
        </select>
        <button class="btn btn-ghost" type="submit"><?= icon('filter', 15) ?> 筛选</button>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>客户</th><th>联系方式</th><th>主机</th><th>最后登录</th><th>状态</th><th></th></tr></thead>
            <tbody>
            <?php if ($clients === []): ?>
                <tr><td colspan="6">
                    <div class="empty" style="padding:50px 20px;">
                        <div class="empty-icon"><?= icon('users', 24) ?></div>
                        <div class="empty-title">暂无客户</div>
                        <div class="empty-sub">客户会在开通主机时自动创建，也可以手动添加</div>
                        <a class="btn btn-primary" href="<?= url('/admin/clients/create') ?>"><?= icon('plus', 16) ?> 新建客户</a>
                    </div>
                </td></tr>
            <?php else: ?>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td>
                            <div class="flex items-center gap-12">
                                <span class="avatar avatar-sm"><?= e(initials($client['name'] ?: $client['username'])) ?></span>
                                <div>
                                    <div class="cell-main"><a href="<?= url('/admin/clients/' . $client['id']) ?>" style="color:var(--ink);"><?= e($client['username']) ?></a></div>
                                    <div class="cell-sub"><?= e($client['name'] ?: '未填写名称') ?></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div class="cell-main" style="font-weight:500;"><?= e($client['email'] ?: '—') ?></div>
                            <div class="cell-sub"><?= e($client['phone'] ?: '未填写手机') ?></div>
                        </td>
                        <td><span class="badge badge-neutral"><?= (int) $client['hosting_count'] ?> 台</span></td>
                        <td class="text-xs muted"><?= $client['last_login_at'] ? e($client['last_login_at']) : '从未登录' ?></td>
                        <td><span class="status-dot status-<?= (int) $client['status'] === 1 ? 'success' : 'neutral' ?>"><?= (int) $client['status'] === 1 ? '正常' : '已停用' ?></span></td>
                        <td><div class="table-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/clients/' . $client['id']) ?>">详情</a></div></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?= pager($pagination) ?>
</div>
