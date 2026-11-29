<?php
$planJson = [];
foreach ($plans as $plan) {
    $planJson[(string) $plan['id']] = [
        'name' => $plan['name'],
        'server_id' => (int) $plan['server_id'],
        'web_mb' => (int) $plan['web_mb'],
        'db_mb' => (int) $plan['db_mb'],
        'traffic_gb' => (int) $plan['traffic_gb'],
        'domain_limit' => (int) $plan['domain_limit'],
        'php_version' => $plan['php_version'],
    ];
}
$value = static function (string $key, mixed $default = '') use ($selectedPlan, $selectedClientId) {
    if ($key === 'client_id' && $selectedClientId > 0) {
        return old($key, $selectedClientId);
    }
    return old($key, $selectedPlan[$key] ?? $default);
};
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.7fr) minmax(280px, .8fr); align-items: start;">
    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy">
                <div class="panel-title">开通虚拟主机</div>
                <div class="panel-sub">系统将自动在宝塔创建站点、FTP 与数据库，并写入主机记录</div>
            </div>
        </div>
        <form action="<?= url('/admin/hostings') ?>" method="post" id="hosting-form">
            <?= csrf_field() ?>
            <div class="panel-body">
                <div class="section-title"><?= icon('user', 16) ?> 客户与登录账号</div>
                <div class="form-grid">
                    <div class="form-field full">
                        <label class="label" for="client_id">绑定客户</label>
                        <select class="select" id="client_id" name="client_id">
                            <option value="0">自动创建新客户（使用下方账号密码）</option>
                            <?php foreach ($clients as $client): ?>
                                <option value="<?= (int) $client['id'] ?>" <?= (string) $value('client_id') === (string) $client['id'] ? 'selected' : '' ?>>
                                    <?= e($client['username']) ?><?= $client['name'] ? ' · ' . e($client['name']) : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="field-hint">选择已有客户时，主机将挂在客户名下；自动创建则使用下方主机账号作为客户登录账号。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="username">主机账号 <span class="req">*</span></label>
                        <input class="input" type="text" id="username" name="username" value="<?= e($value('username')) ?>" placeholder="例如 example.com 或 myhost01" required>
                        <div class="field-hint">支持字母、数字、点、下划线、短横线；填域名则直接建站。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="password">初始密码 <span class="req">*</span></label>
                        <div class="input-group">
                            <input class="input" type="text" id="password" name="password" value="<?= e($value('password', random_str(12))) ?>" minlength="6" required>
                            <button class="btn btn-ghost" type="button" data-generate-password="#password"><?= icon('refresh', 14) ?> 随机</button>
                        </div>
                        <div class="field-hint">同时用于客户面板登录、FTP 与数据库初始密码。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="client_name">客户名称</label>
                        <input class="input" type="text" id="client_name" name="client_name" value="<?= e($value('client_name')) ?>" placeholder="自动创建客户时使用，可留空">
                    </div>
                    <div class="form-field">
                        <label class="label" for="client_email">客户邮箱</label>
                        <input class="input" type="email" id="client_email" name="client_email" value="<?= e($value('client_email')) ?>" placeholder="用于后续通知，可留空">
                    </div>
                </div>

                <div class="divider"></div>
                <div class="section-title"><?= icon('sliders', 16) ?> 资源配额</div>
                <div class="form-grid">
                    <div class="form-field full">
                        <label class="label" for="plan_id">套餐</label>
                        <select class="select" id="plan_id" name="plan_id">
                            <option value="0">不使用套餐（手动配置）</option>
                            <?php foreach ($plans as $plan): ?>
                                <option value="<?= (int) $plan['id'] ?>" <?= (string) $value('plan_id') === (string) $plan['id'] ? 'selected' : '' ?>><?= e($plan['name']) ?> · <?= e(format_mb($plan['web_mb'])) ?> / <?= e(format_mb($plan['db_mb'])) ?> / <?= (int) $plan['traffic_gb'] ?>GB</option>
                            <?php endforeach; ?>
                        </select>
                        <div class="field-hint">选择套餐后将自动填充资源配额与默认 PHP 版本。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="server_id">宝塔节点 <span class="req">*</span></label>
                        <select class="select" id="server_id" name="server_id" required>
                            <?php if ($servers === []): ?><option value="">请先添加宝塔节点</option><?php endif; ?>
                            <?php foreach ($servers as $server): ?>
                                <option value="<?= (int) $server['id'] ?>" <?= (string) $value('server_id') === (string) $server['id'] ? 'selected' : '' ?>><?= e($server['name']) ?> · <?= e($server['host']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="php_version">PHP 版本</label>
                        <select class="select" id="php_version" name="php_version">
                            <?php foreach ($phpVersions as $version): ?>
                                <option value="<?= e($version) ?>" <?= (string) $value('php_version', $defaultPhp) === (string) $version ? 'selected' : '' ?>>PHP <?= e($version) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="web_mb">网页空间（MB） <span class="req">*</span></label>
                        <input class="input" type="number" id="web_mb" name="web_mb" value="<?= e($value('web_mb', 1024)) ?>" min="1" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="db_mb">数据库空间（MB） <span class="req">*</span></label>
                        <input class="input" type="number" id="db_mb" name="db_mb" value="<?= e($value('db_mb', 256)) ?>" min="1" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="traffic_gb">月流量（GB） <span class="req">*</span></label>
                        <input class="input" type="number" id="traffic_gb" name="traffic_gb" value="<?= e($value('traffic_gb', 50)) ?>" min="1" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="domain_limit">域名绑定数</label>
                        <input class="input" type="number" id="domain_limit" name="domain_limit" value="<?= e($value('domain_limit', 5)) ?>" min="0">
                        <div class="field-hint">0 表示不限制。</div>
                    </div>
                    <div class="form-field">
                        <label class="label">主机类型</label>
                        <label class="switch">
                            <input type="checkbox" name="is_cdn" value="1" <?= $value('is_cdn') ? 'checked' : '' ?>>
                            <span class="switch-track"></span>
                            <span>CDN 主机（不创建 FTP 与数据库）</span>
                        </label>
                    </div>
                    <div class="form-field">
                        <label class="label" for="primary_domain">主域名</label>
                        <input class="input" type="text" id="primary_domain" name="primary_domain" value="<?= e($value('primary_domain')) ?>" placeholder="留空则使用账号域名或自动生成">
                        <div class="field-hint">若账号本身是域名，会自动作为主域名。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="expiry_date">到期日期</label>
                        <input class="input" type="date" id="expiry_date" name="expiry_date" value="<?= e($value('expiry_date')) ?>">
                        <div class="field-hint">留空表示永久有效。</div>
                    </div>
                    <div class="form-field full">
                        <label class="label" for="remark">备注</label>
                        <input class="input" type="text" id="remark" name="remark" value="<?= e($value('remark')) ?>" placeholder="例如：客户订单号、活动名称">
                    </div>
                </div>
            </div>
            <div class="panel-foot" style="display:flex; gap:10px;">
                <button class="btn btn-primary" type="submit"><?= icon('plus', 16) ?> 确认开通</button>
                <a class="btn btn-ghost" href="<?= url('/admin/hostings') ?>">取消</a>
            </div>
        </form>
    </div>

    <div class="flex-col gap-16">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">开通说明</div><div class="panel-sub">自动完成的操作</div></div></div>
            <div class="panel-body">
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">创建宝塔站点</div><div class="timeline-meta">按主域名创建站点，绑定根目录并设置 PHP 版本。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">创建 FTP 与数据库</div><div class="timeline-meta">使用规范化账号，密码与主机初始密码一致。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">写入资源配额</div><div class="timeline-meta">监控任务会定时统计空间与流量，超限自动暂停。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">生成客户账号</div><div class="timeline-meta">客户可使用主机账号登录客户面板。</div></div>
                </div>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">小提示</div></div></div>
            <div class="panel-body">
                <div class="alert alert-info" style="margin-bottom:12px;"><?= icon('info', 15) ?><span>开通前请确认节点「测试连接」成功，并且主域名已在 DNS 中解析到该节点。</span></div>
                <div class="alert alert-warning" style="margin-bottom:0;"><?= icon('alert', 15) ?><span>若主域名留空且节点未配置默认域名后缀，将生成 <code>*.skylark.local</code> 临时域名，客户可稍后绑定正式域名。</span></div>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        const plans = <?= json_encode($planJson, JSON_UNESCAPED_UNICODE) ?>;
        const select = document.getElementById('plan_id');
        if (!select) return;
        const fields = ['web_mb', 'db_mb', 'traffic_gb', 'domain_limit', 'php_version', 'server_id'];
        select.addEventListener('change', function () {
            const plan = plans[this.value];
            if (!plan) return;
            fields.forEach(function (name) {
                const input = document.querySelector('[name="' + name + '"]');
                if (!input) return;
                let value = plan[name];
                if (name === 'php_version' && !value) return;
                if (name === 'server_id' && !value) return;
                if (name === 'php_version') {
                    const option = Array.from(input.options).find(o => o.value === value);
                    if (!option) return;
                }
                input.value = value;
            });
        });
    })();
</script>
