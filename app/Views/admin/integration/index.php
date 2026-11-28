<?php
$serverUrlHost = parse_url(app_url(), PHP_URL_HOST) ?: 'panel.example.com';
$paramsRows = [
    ['cfif', '连接测试', 'mn_bh, mn_key, mn_keye, mn_vs, username', '验证服务器配置是否正确'],
    ['kt', '开通主机', 'username, password, webdx, sqldx, sizemax, type, ymbds, dqtime', '创建站点、FTP、数据库并写入配额'],
    ['zt', '暂停主机', 'username', '停用站点与 FTP，保留数据'],
    ['jc', '解除暂停', 'username', '恢复站点与 FTP 访问'],
    ['xf', '续费', 'username, setdate', '更新到期日期，必要时自动恢复'],
    ['tz', '删除主机', 'username', '删除宝塔站点、FTP、数据库与记录'],
    ['czmm', '重置密码', 'username, password', '同步 FTP 与客户面板登录密码'],
    ['zjmode', '修改配额', 'username, websize, sqlsize, ll, php', '调整空间、流量与 PHP 版本'],
    ['info', '查询主机', 'username', '返回状态、到期时间与用量（扩展接口）'],
];
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(300px, .9fr); align-items: start;">
    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy">
                    <div class="panel-title">MNBT 兼容接口</div>
                    <div class="panel-sub">原有魔方财务 / ProKVM 插件无需修改，直接指向本系统即可</div>
                </div>
                <div class="panel-actions"><?= $apiEnabled ? '<span class="status-dot status-success">接口已启用</span>' : '<span class="status-dot status-neutral">接口未启用</span>' ?></div>
            </div>
            <div class="panel-body">
                <?php if (!$apiEnabled || $apiKey === ''): ?>
                    <div class="alert alert-warning"><?= icon('alert', 15) ?><span>API 尚未启用或密钥为空，请先前往 <a href="<?= url('/admin/settings?tab=api') ?>">系统设置 → API</a> 完成配置。</span></div>
                <?php endif; ?>
                <div class="form-grid">
                    <div class="form-field full">
                        <div class="label">接口地址</div>
                        <div class="copy-field"><code><?= e($endpoint) ?></code><button class="copy-btn" type="button" data-copy="<?= e($endpoint) ?>"><?= icon('copy', 14) ?></button></div>
                    </div>
                    <div class="form-field full">
                        <div class="label">全局 API 密钥（mn_key / 财务系统中填「密码」）</div>
                        <div class="copy-field"><code><?= e($apiKey ?: '尚未生成') ?></code><button class="copy-btn" type="button" data-copy="<?= e($apiKey) ?>"><?= icon('copy', 14) ?></button></div>
                    </div>
                </div>
                <div class="divider"></div>
                <div class="grid-2" style="gap:14px;">
                    <div>
                        <div class="section-title" style="margin-bottom:8px;"><?= icon('package', 15) ?> 魔方财务配置</div>
                        <div class="text-sm muted" style="line-height:2;">
                            服务器模块：<strong>梦奈宝塔对接模块</strong><br>
                            IP 地址：<strong>节点代号（mn_bh）</strong><br>
                            主机名：<strong class="mono"><?= e($serverUrlHost) ?></strong><br>
                            用户名：<strong>节点调用密钥</strong><br>
                            密码：<strong>全局 API 密钥</strong><br>
                            插件版本：<strong>mn_vs = 16</strong>
                        </div>
                    </div>
                    <div>
                        <div class="section-title" style="margin-bottom:8px;"><?= icon('cloud', 15) ?> ProKVM 配置</div>
                        <div class="text-sm muted" style="line-height:2;">
                            对接方式：<strong>MNBT 虚拟主机模块</strong><br>
                            服务器地址：<strong>节点代号（mn_bh）</strong><br>
                            主机名：<strong class="mono"><?= e($serverUrlHost) ?></strong><br>
                            用户名：<strong>节点调用密钥</strong><br>
                            密码：<strong>全局 API 密钥</strong><br>
                            SSL：<strong>按本站是否 HTTPS 选择</strong>
                        </div>
                    </div>
                </div>
                <div class="alert alert-info" style="margin-top:18px; margin-bottom:0;">
                    <?= icon('info', 15) ?>
                    <span>本系统完整保留了 MNBT 的鉴权方式与参数结构：<code>mn_bh</code> 对应节点代号、<code>mn_keye</code> 对应节点调用密钥、<code>mn_key</code> 对应全局 API 密钥。所有返回均为 <code>{"code":200,"msg":"..."}</code> 结构。</span>
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">节点对接参数</div><div class="panel-sub">每个节点使用独立的调用密钥</div></div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>节点</th><th>节点代号</th><th>调用密钥</th><th>状态</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($servers === []): ?>
                        <tr><td colspan="5"><div class="table-empty">请先添加宝塔节点</div></td></tr>
                    <?php else: ?>
                        <?php foreach ($servers as $server): ?>
                            <tr>
                                <td><div class="cell-main"><?= e($server['name']) ?></div><div class="cell-sub"><?= e($server['host']) ?>:<?= (int) $server['port'] ?></div></td>
                                <td><span class="mono"><?= e($server['code']) ?></span><button class="copy-btn" type="button" data-copy="<?= e($server['code']) ?>"><?= icon('copy', 12) ?></button></td>
                                <td><span class="mono text-xs"><?= e(mask_secret($server['call_key'], 10)) ?></span><button class="copy-btn" type="button" data-copy="<?= e($server['call_key']) ?>"><?= icon('copy', 12) ?></button></td>
                                <td><span class="badge <?= $server['status'] === 'active' ? 'badge-success' : 'badge-neutral' ?>"><?= $server['status'] === 'active' ? '可用' : '停用' ?></span></td>
                                <td><a class="btn btn-ghost btn-sm" href="<?= url('/admin/servers/' . $server['id']) ?>">查看</a></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">接口列表</div><div class="panel-sub">POST 请求，参数以表单方式提交</div></div></div>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>gn</th><th>功能</th><th>主要参数</th><th>说明</th></tr></thead>
                    <tbody>
                    <?php foreach ($paramsRows as $row): ?>
                        <tr>
                            <td><span class="badge badge-brand mono"><?= e($row[0]) ?></span></td>
                            <td class="cell-main" style="font-weight:600;"><?= e($row[1]) ?></td>
                            <td class="mono text-xs"><?= e($row[2]) ?></td>
                            <td class="text-xs muted"><?= e($row[3]) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">调用示例</div></div></div>
            <div class="panel-body">
                <div class="code-block">curl -X POST \
  '<?= e($endpoint) ?>?gn=cfif' \
  -d 'mn_bh=节点代号' \
  -d 'mn_key=<?= e($apiKey ?: '全局API密钥') ?>' \
  -d 'mn_keye=节点调用密钥' \
  -d 'mn_vs=16' \
  -d 'username=test'</div>
                <div class="field-hint" style="margin-top:10px;">成功时返回：<code>{"code":200,"msg":"连接验证成功！"}</code></div>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">最近 API 调用</div><div class="panel-sub">最新 12 条</div></div><div class="panel-actions"><a class="btn btn-ghost btn-sm" href="<?= url('/admin/logs?tab=api') ?>">全部</a></div></div>
            <div class="panel-body" style="padding-top:10px; padding-bottom:10px;">
                <?php if ($apiLogs === []): ?>
                    <div class="empty" style="padding:20px 0;"><div class="empty-sub">暂无调用记录</div></div>
                <?php else: ?>
                    <div class="list">
                        <?php foreach ($apiLogs as $log): ?>
                            <div class="list-item">
                                <span class="stat-icon <?= (int) $log['code'] === 200 ? 'green' : 'amber' ?>" style="width:30px;height:30px;border-radius:8px;font-size:11px;"><?= icon((int) $log['code'] === 200 ? 'check' : 'alert', 14) ?></span>
                                <div class="list-main">
                                    <div class="list-title mono" style="font-size:11.5px;"><?= e($log['action']) ?> · <?= e($log['username'] ?: '—') ?></div>
                                    <div class="list-sub"><span><?= e($log['server_code']) ?></span><span><?= e(date('m-d H:i', strtotime($log['created_at']))) ?></span></div>
                                </div>
                                <span class="badge <?= (int) $log['code'] === 200 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $log['code'] ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">兼容性说明</div></div></div>
            <div class="panel-body">
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">响应格式 1:1 兼容</div><div class="timeline-meta">code / msg 字段与 MNBT 一致，现有插件可直接识别。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">密码与配额同步</div><div class="timeline-meta">开通时使用财务系统传入的密码与配额；主机账号同时作为客户面板账号。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">到期与暂停联动</div><div class="timeline-meta">续费会自动解除到期的暂停状态；删除会清理宝塔站点。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">新增 info 接口</div><div class="timeline-meta">用于查询主机实时用量，现有插件不会受影响。</div></div>
                </div>
            </div>
        </div>
    </div>
</div>
