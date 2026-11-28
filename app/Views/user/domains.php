<?php
$hosting = $currentHosting;
$param = '?hosting=' . $hosting['id'];
$count = count($domains);
$limit = (int) $hosting['domain_limit'];
$pct = $limit > 0 ? min(100, ($count / $limit) * 100) : 0;
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(300px, .8fr); align-items: start;">
    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy"><div class="panel-title">已绑定域名</div><div class="panel-sub">共 <?= $count ?> 个 · <?= $limit === 0 ? '不限制数量' : '最多 ' . $limit . ' 个' ?></div></div>
            <div class="panel-actions">
                <form action="<?= url('/user/domains/sync' . $param) ?>" method="post"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh', 14) ?> 同步</button></form>
            </div>
        </div>
        <?php if ($limit > 0): ?>
            <div style="padding: 14px 22px 0;">
                <div class="quota-label"><span class="text-xs muted">域名配额</span><small><?= $count ?> / <?= $limit ?></small></div>
                <div class="quota-bar <?= $pct >= 90 ? 'is-danger' : '' ?>"><span style="width:<?= round($pct) ?>%"></span></div>
            </div>
        <?php endif; ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>域名</th><th>类型</th><th>绑定时间</th><th></th></tr></thead>
                <tbody>
                <?php if ($domains === []): ?>
                    <tr><td colspan="4">
                        <div class="empty" style="padding:40px 20px;">
                            <div class="empty-icon" style="width:46px;height:46px;"><?= icon('globe', 21) ?></div>
                            <div class="empty-title">还没有绑定域名</div>
                            <div class="empty-sub">绑定域名后，请将域名 A 记录解析到服务器 IP</div>
                        </div>
                    </td></tr>
                <?php else: ?>
                    <?php foreach ($domains as $domain): ?>
                        <tr>
                            <td>
                                <div class="flex items-center gap-8">
                                    <span class="mono" style="font-weight:600;"><?= e($domain['domain']) ?></span>
                                    <button class="copy-btn" type="button" data-copy="<?= e($domain['domain']) ?>"><?= icon('copy', 12) ?></button>
                                </div>
                            </td>
                            <td><?= (int) $domain['is_primary'] === 1 ? '<span class="badge badge-brand">主域名</span>' : '<span class="badge badge-neutral">附加域名</span>' ?></td>
                            <td class="text-xs muted"><?= e($domain['created_at']) ?></td>
                            <td class="right">
                                <?php if ((int) $domain['is_primary'] === 0): ?>
                                    <form action="<?= url('/user/domains/remove' . $param) ?>" method="post" data-confirm="确定解绑域名「<?= e($domain['domain']) ?>」吗？" data-confirm-title="解绑域名">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="domain" value="<?= e($domain['domain']) ?>">
                                        <button class="btn btn-danger-soft btn-sm" type="submit"><?= icon('trash', 13) ?> 解绑</button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-xs muted">主域名</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">绑定新域名</div><div class="panel-sub">解析生效后即可访问</div></div></div>
            <form action="<?= url('/user/domains/add' . $param) ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-field">
                        <label class="label" for="domain">域名</label>
                        <input class="input" type="text" id="domain" name="domain" placeholder="www.example.com" required>
                        <div class="field-hint">请填写不含 http:// 的完整域名；如需同时绑定根域名，请分别添加。</div>
                    </div>
                    <button class="btn btn-primary btn-block" type="submit"><?= icon('plus', 15) ?> 绑定域名</button>
                </div>
            </form>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">DNS 解析提示</div></div></div>
            <div class="panel-body">
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">添加 A 记录</div><div class="timeline-meta">主机记录 @ 或 www，记录值填写服务器 IP。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">等待解析生效</div><div class="timeline-meta">通常 10 分钟内生效，最长可能需要 24 小时。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">申请 SSL</div><div class="timeline-meta">解析生效后前往 SSL 页面一键申请免费证书。</div></div>
                </div>
            </div>
        </div>
    </div>
</div>
