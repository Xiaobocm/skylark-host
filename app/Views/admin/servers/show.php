<?php
$healthy = (int) $server['last_check_ok'] === 1;
$endpoint = app_url() . '/api/api.php';
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.7fr) minmax(300px, .8fr); align-items: start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">节点概览</div>
                    <div class="panel-sub"><?= e($server['remark'] ?: '暂无备注') ?></div>
                </div>
                <div class="panel-actions">
                    <?= $server['status'] === 'active' ? '<span class="status-dot status-success">已启用</span>' : '<span class="status-dot status-neutral">已停用</span>' ?>
                </div>
            </div>
            <div class="panel-body">
                <div class="detail-list">
                    <div class="detail-item"><div class="label-text">节点名称</div><div class="value"><?= e($server['name']) ?></div></div>
                    <div class="detail-item"><div class="label-text">节点代号 / mn_bh</div><div class="value mono"><?= e($server['code']) ?></div></div>
                    <div class="detail-item"><div class="label-text">面板地址</div><div class="value mono"><?= e($server['host']) ?>:<?= (int) $server['port'] ?></div></div>
                    <div class="detail-item"><div class="label-text">访问协议</div><div class="value"><?= $server['secure'] ? 'HTTPS' : 'HTTP' ?></div></div>
                    <div class="detail-item"><div class="label-text">操作系统</div><div class="value"><?= $server['os_type'] === 'windows' ? 'Windows' : 'Linux' ?></div></div>
                    <div class="detail-item"><div class="label-text">站点根目录</div><div class="value mono"><?= e($server['site_root']) ?></div></div>
                    <div class="detail-item"><div class="label-text">默认 PHP</div><div class="value">PHP <?= e($server['default_php']) ?></div></div>
                    <div class="detail-item"><div class="label-text">主机数量</div><div class="value"><?= (int) $hostingCount ?> 台</div></div>
                    <div class="detail-item"><div class="label-text">最近检测</div><div class="value"><?= $server['last_check_at'] ? e($server['last_check_at']) : '尚未检测' ?></div></div>
                    <div class="detail-item"><div class="label-text">检测结果</div><div class="value"><?= $server['last_check_msg'] ? e($server['last_check_msg']) : '—' ?></div></div>
                </div>
                <div class="form-actions">
                    <form action="<?= url('/admin/servers/' . $server['id'] . '/test') ?>" method="post">
                        <?= csrf_field() ?>
                        <button class="btn btn-primary" type="submit"><?= icon('refresh', 16) ?> 测试连接</button>
                    </form>
                    <a class="btn btn-ghost" href="<?= url('/admin/servers/' . $server['id'] . '/edit') ?>"><?= icon('edit', 16) ?> 编辑配置</a>
                    <span class="right"></span>
                    <?php if ((int) $hostingCount === 0): ?>
                        <form action="<?= url('/admin/servers/' . $server['id'] . '/delete') ?>" method="post" data-confirm="确定删除节点「<?= e($server['name']) ?>」吗？该操作不可恢复。" data-confirm-title="删除宝塔节点">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger-soft" type="submit"><?= icon('trash', 16) ?> 删除节点</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">该节点下的主机</div>
                    <div class="panel-sub">最近 12 台，按开通时间倒序</div>
                </div>
                <div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings?server_id=' . $server['id']) ?>">查看全部</a></div>
            </div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>主机</th><th>客户</th><th>状态</th><th>到期</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($hostings === []): ?>
                        <tr><td colspan="5"><div class="table-empty">该节点还未开通主机</div></td></tr>
                    <?php else: ?>
                        <?php foreach ($hostings as $item): ?>
                            <tr>
                                <td>
                                    <div class="cell-main"><?= e($item['primary_domain'] ?: $item['username']) ?></div>
                                    <div class="cell-sub mono"><?= e($item['username']) ?></div>
                                </td>
                                <td><?= e($item['client_username']) ?></td>
                                <td><?= status_dot($item['status']) ?></td>
                                <td><?= e($item['expiry_date'] ?: '永久') ?></td>
                                <td class="right"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/hostings/' . $item['id']) ?>">管理</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">财务系统对接参数</div>
                    <div class="panel-sub">魔方财务 / ProKVM 通用</div>
                </div>
            </div>
            <div class="panel-body">
                <div class="section">
                    <div class="label">节点代号（服务器 IP / mn_bh）</div>
                    <div class="copy-field"><code><?= e($server['code']) ?></code><button class="copy-btn" type="button" data-copy="<?= e($server['code']) ?>"><?= icon('copy', 14) ?></button></div>
                </div>
                <div class="section">
                    <div class="label">节点调用密钥（用户名 / 哈希密码）</div>
                    <div class="copy-field"><code><?= e($server['call_key']) ?></code><button class="copy-btn" type="button" data-copy="<?= e($server['call_key']) ?>"><?= icon('copy', 14) ?></button></div>
                </div>
                <div class="section">
                    <div class="label">API 接口地址</div>
                    <div class="copy-field"><code><?= e($endpoint) ?></code><button class="copy-btn" type="button" data-copy="<?= e($endpoint) ?>"><?= icon('copy', 14) ?></button></div>
                </div>
                <form action="<?= url('/admin/servers/' . $server['id'] . '/regenerate-key') ?>" method="post" data-confirm="重置后，财务系统中该节点的调用密钥会立即失效，需要同步更新。确定继续吗？" data-confirm-title="重置节点调用密钥" data-confirm-button="确认重置">
                    <?= csrf_field() ?>
                    <button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh', 14) ?> 重置调用密钥</button>
                </form>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">连接状态</div></div></div>
            <div class="panel-body">
                <div class="flex items-center gap-12">
                    <span class="stat-icon <?= $healthy ? 'green' : 'amber' ?>" style="width:48px;height:48px;border-radius:14px;"><?= icon($healthy ? 'check-circle' : 'alert', 22) ?></span>
                    <div>
                        <div style="font-weight:650;"><?= $healthy ? '连接正常' : ($server['last_check_at'] ? '连接异常' : '等待检测') ?></div>
                        <div class="text-xs muted" style="margin-top:3px;"><?= $server['last_check_msg'] ? e(truncate($server['last_check_msg'], 60)) : '点击「测试连接」验证面板 API' ?></div>
                    </div>
                </div>
                <div class="divider"></div>
                <div class="field-hint">如果测试失败，请检查宝塔 API 是否开启、服务器安全组与面板端口是否放行，以及本机 IP 是否在 API 白名单中。</div>
            </div>
        </div>
    </div>
</div>
