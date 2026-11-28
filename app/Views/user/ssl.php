<?php
$hosting = $currentHosting;
$param = '?hosting=' . $hosting['id'];
$domainCount = count($domains);
?>
<?php if ($warning): ?><div class="alert alert-warning"><?= icon('alert', 15) ?><span><?= e($warning) ?></span></div><?php endif; ?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.4fr) minmax(300px, .8fr); align-items:start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-body" style="padding:26px;">
                <div class="flex items-start gap-16" style="flex-wrap:wrap;">
                    <span class="stat-icon <?= $hasCert ? 'green' : 'amber' ?>" style="width:58px;height:58px;border-radius:16px;"><?= icon($hasCert ? 'shield' : 'lock', 27) ?></span>
                    <div style="flex:1; min-width:220px;">
                        <div class="flex items-center gap-8">
                            <h2 style="font-size:18px; font-weight:700;"><?= $hasCert ? 'SSL 证书已启用' : '尚未配置 SSL 证书' ?></h2>
                            <span class="status-dot status-<?= $hasCert ? 'success' : 'warning' ?>"><?= $hasCert ? 'HTTPS 可用' : '仅 HTTP' ?></span>
                        </div>
                        <p class="text-sm muted" style="margin-top:8px; line-height:1.8;">
                            <?= $hasCert ? '您的站点已部署证书，访客可以通过 HTTPS 安全访问。' : '为站点申请 Let\'s Encrypt 免费证书，开启 HTTPS 加密访问，提升访客信任与搜索排名。' ?>
                            <?php if ($notAfter): ?><br>证书有效期至：<strong><?= e($notAfter) ?></strong><?php endif; ?>
                        </p>
                    </div>
                    <div class="flex-col gap-8">
                        <form action="<?= url('/user/ssl/apply' . $param) ?>" method="post" data-confirm="将向 Let's Encrypt 申请证书，请确认所有域名已解析到本服务器。确定继续吗？" data-confirm-title="申请 SSL 证书" data-confirm-style="primary" data-confirm-button="开始申请">
                            <?= csrf_field() ?>
                            <button class="btn btn-primary" type="submit"><?= icon('zap', 16) ?> <?= $hasCert ? '重新申请 / 续签' : '一键申请免费证书' ?></button>
                        </form>
                        <?php if ($hasCert): ?>
                            <form action="<?= url('/user/ssl/close' . $param) ?>" method="post" data-confirm="关闭 SSL 后，HTTPS 将不可用。确定关闭吗？" data-confirm-title="关闭 SSL">
                                <?= csrf_field() ?>
                                <button class="btn btn-danger-soft" type="submit"><?= icon('lock', 15) ?> 关闭 SSL</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">证书覆盖的域名</div><div class="panel-sub">申请证书时会包含以下全部域名（共 <?= $domainCount ?> 个）</div></div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>域名</th><th>类型</th><th>解析状态</th></tr></thead>
                    <tbody>
                    <?php if ($domains === []): ?>
                        <tr><td colspan="3"><div class="table-empty">请先绑定域名后再申请 SSL</div></td></tr>
                    <?php else: ?>
                        <?php foreach ($domains as $domain): ?>
                            <tr>
                                <td><span class="mono" style="font-weight:600;"><?= e($domain['domain']) ?></span></td>
                                <td><?= (int) $domain['is_primary'] === 1 ? '<span class="badge badge-brand">主域名</span>' : '<span class="badge badge-neutral">附加</span>' ?></td>
                                <td><span class="badge badge-neutral">需自行确认 DNS</span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">强制 HTTPS</div><div class="panel-sub">将所有 HTTP 请求 301 跳转到 HTTPS</div></div></div>
            <div class="panel-body">
                <div class="flex items-center justify-between gap-16" style="flex-wrap:wrap;">
                    <div class="text-sm muted" style="max-width:520px; line-height:1.8;">
                        开启后，访客通过 http:// 访问时会自动跳转到 https://。请确保证书已正确部署，否则可能导致网站无法访问。
                    </div>
                    <form action="<?= url('/user/ssl/force-https' . $param) ?>" method="post">
                        <?= csrf_field() ?>
                        <input type="hidden" name="enable" value="1">
                        <button class="btn btn-ghost" type="submit"><?= icon('lock', 15) ?> 开启强制 HTTPS</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">申请条件</div></div></div>
            <div class="panel-body">
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">域名已解析</div><div class="timeline-meta">所有待签发域名必须已经 A 记录到本服务器 IP。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">80 端口可访问</div><div class="timeline-meta">Let's Encrypt 需要通过 HTTP 验证域名所有权。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">未被防火墙拦截</div><div class="timeline-meta">CDN、WAF 或安全组可能影响验证，请临时放行。</div></div>
                </div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">安全提示</div></div></div>
            <div class="panel-body">
                <div class="alert alert-info" style="margin-bottom:0;"><?= icon('shield', 15) ?><span>证书由 Let's Encrypt 免费签发，有效期 90 天；可在到期前重新申请续签。建议联系服务商配置自动续签。</span></div>
            </div>
        </div>
    </div>
</div>
