<?php
$tabs = [
    'general' => ['label' => '站点设置', 'icon' => 'sliders'],
    'api' => ['label' => 'API 与对接', 'icon' => 'key'],
    'provisioning' => ['label' => '开通设置', 'icon' => 'server'],
    'security' => ['label' => '安全设置', 'icon' => 'shield'],
];
$endpoint = app_url() . '/api/api.php';
$cronUrl = app_url() . '/cron.php?token=' . e($settings['cron_token'] ?? '');
?>
<div class="tabs">
    <?php foreach ($tabs as $key => $item): ?>
        <a class="tab <?= $tab === $key ? 'is-active' : '' ?>" href="<?= url('/admin/settings?tab=' . $key) ?>"><?= e($item['label']) ?></a>
    <?php endforeach; ?>
</div>

<?php if ($tab === 'general'): ?>
    <div class="grid-2" style="grid-template-columns: minmax(0, 1.4fr) minmax(300px, .8fr); align-items: start;">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">站点信息</div><div class="panel-sub">展示在登录页、客户面板与浏览器标题中</div></div></div>
            <form action="<?= url('/admin/settings/general') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="label" for="site_name">站点名称</label>
                            <input class="input" type="text" id="site_name" name="site_name" value="<?= e($settings['site_name'] ?? '') ?>" required>
                        </div>
                        <div class="form-field">
                            <label class="label" for="site_tagline">站点标语</label>
                            <input class="input" type="text" id="site_tagline" name="site_tagline" value="<?= e($settings['site_tagline'] ?? '') ?>">
                        </div>
                        <div class="form-field full">
                            <label class="label" for="footer_text">页脚版权 / 品牌文案</label>
                            <input class="input" type="text" id="footer_text" name="footer_text" value="<?= e($settings['footer_text'] ?? '') ?>">
                        </div>
                        <div class="form-field">
                            <label class="label" for="support_contact">客服联系方式</label>
                            <input class="input" type="text" id="support_contact" name="support_contact" value="<?= e($settings['support_contact'] ?? '') ?>" placeholder="QQ / 微信 / 邮箱 / TG">
                        </div>
                        <div class="form-field">
                            <label class="label" for="default_theme">默认主题</label>
                            <select class="select" id="default_theme" name="default_theme">
                                <option value="light" <?= ($settings['default_theme'] ?? 'light') === 'light' ? 'selected' : '' ?>>浅色（推荐）</option>
                                <option value="dark" <?= ($settings['default_theme'] ?? '') === 'dark' ? 'selected' : '' ?>>深色</option>
                            </select>
                            <div class="field-hint">用户仍可通过右上角切换主题，选择会保存在浏览器。</div>
                        </div>
                        <div class="form-field full">
                            <label class="label" for="panel_announcement">客户面板公告</label>
                            <textarea class="textarea" id="panel_announcement" name="panel_announcement" rows="4" placeholder="显示在客户控制台顶部，支持纯文本"><?= e($settings['panel_announcement'] ?? '') ?></textarea>
                        </div>
                        <div class="form-field">
                            <label class="label" for="default_ui">默认界面风格</label>
                            <select class="select" id="default_ui" name="default_ui">
                                <option value="md3" <?= ($settings['default_ui'] ?? 'md3') !== 'winui' ? 'selected' : '' ?>>Material Design 3（圆润 · 灵动）</option>
                                <option value="winui" <?= ($settings['default_ui'] ?? '') === 'winui' ? 'selected' : '' ?>>WinUI / Fluent（清爽 · 亚克力）</option>
                            </select>
                            <div class="field-hint">用户仍可在右上角调色板中自由切换，本地选择会优先生效。</div>
                        </div>
                        <div class="form-field">
                            <label class="label" for="default_accent">默认主题强调色</label>
                            <div class="flex items-center gap-8">
                                <input type="color" id="default_accent" name="default_accent" value="<?= e($settings['default_accent'] ?? '#6750A4') ?>" style="width:52px;height:40px;border:0;background:transparent;cursor:pointer;">
                                <input class="input" type="text" id="default_accent_text" value="<?= e($settings['default_accent'] ?? '#6750A4') ?>" readonly style="min-height:40px;padding:0 12px;flex:1;">
                            </div>
                            <div class="field-hint">预设色与自定义颜色均支持，可在右上角实时预览。</div>
                        </div>
                        <div class="form-field">
                            <label class="switch">
                                <input type="checkbox" name="public_status_enabled" value="1" <?= setting_bool('public_status_enabled', true) ? 'checked' : '' ?>>
                                <span class="switch-track"></span>
                                <span>启用公开服务状态页（/status）</span>
                            </label>
                            <div class="field-hint" style="margin-left:48px;">仅展示服务可用状态与 24h 可用率，不暴露节点地址等敏感信息。</div>
                        </div>
                        <div class="form-field">
                            <label class="switch">
                                <input type="checkbox" name="alert_webhook_enabled" value="1" <?= setting_bool('alert_webhook_enabled', false) ? 'checked' : '' ?>>
                                <span class="switch-track"></span>
                                <span>服务异常时推送 Webhook 告警</span>
                            </label>
                            <div class="field-hint" style="margin-left:48px;">仅在异常服务集合变化时推送一次，适合接入钉钉 / 飞书 / 企业微信机器人或自建网关。</div>
                        </div>
                        <div class="form-field full">
                            <label class="label" for="alert_webhook_url">告警 Webhook 地址（POST JSON）</label>
                            <input class="input" type="url" id="alert_webhook_url" name="alert_webhook_url" value="<?= e($settings['alert_webhook_url'] ?? '') ?>" placeholder="https://example.com/webhook">
                        </div>
                    </div>
                </div>
                <div class="panel-foot"><button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> 保存设置</button></div>
            </form>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">品牌预览</div></div></div>
            <div class="panel-body">
                <div style="background:linear-gradient(135deg,#0d1530,#1c2664); border-radius:16px; padding:24px; color:#fff;">
                    <span class="brand-mark" style="width:44px;height:44px;"><?= icon('layers', 23) ?></span>
                    <div style="font-size:18px;font-weight:700;margin-top:14px;"><?= e($settings['site_name'] ?? 'SkyLark') ?></div>
                    <div style="font-size:11px;color:#9aa8ce;margin-top:4px;"><?= e($settings['site_tagline'] ?? '') ?></div>
                    <div style="margin-top:18px;font-size:11px;color:#7f8db4;"><?= e($settings['footer_text'] ?? '') ?></div>
                </div>
                <div class="divider"></div>
                <div class="detail-list" style="grid-template-columns:1fr;">
                    <div class="detail-item"><div class="label-text">客户面板入口</div><div class="value mono" style="font-size:11.5px;"><?= e(app_url()) ?>/login?role=client</div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">管理后台入口</div><div class="value mono" style="font-size:11.5px;"><?= e(app_url()) ?>/login?role=admin</div></div>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($tab === 'api'): ?>
    <div class="grid-2" style="grid-template-columns: minmax(0, 1.4fr) minmax(300px, .8fr); align-items: start;">
        <div class="panel">
            <div class="panel-head">
                <div class="panel-head-copy"><div class="panel-title">API 开关与密钥</div><div class="panel-sub">供魔方财务、ProKVM 等外部系统调用</div></div>
                <div class="panel-actions"><?= setting_bool('api_enabled') ? '<span class="status-dot status-success">API 已开启</span>' : '<span class="status-dot status-neutral">API 已关闭</span>' ?></div>
            </div>
            <form action="<?= url('/admin/settings/api') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-field" style="margin-bottom:18px;">
                        <label class="switch">
                            <input type="checkbox" name="api_enabled" value="1" <?= setting_bool('api_enabled') ? 'checked' : '' ?>>
                            <span class="switch-track"></span>
                            <span>启用 API 接口（关闭后所有财务系统请求将被拒绝）</span>
                        </label>
                    </div>
                    <div class="form-field" style="margin-bottom:18px;">
                        <label class="label" for="api_key">全局 API 密钥（mn_key）</label>
                        <div class="input-group">
                            <input class="input mono" type="text" id="api_key" name="api_key" value="<?= e($settings['api_key'] ?? '') ?>" placeholder="点击右侧重新生成">
                            <button class="btn btn-ghost" type="button" data-copy-target="#api_key" data-copy=""><?= icon('copy', 15) ?> 复制</button>
                        </div>
                        <div class="field-hint">财务系统服务器配置中的「密码」填写该值。请勿泄露给无关人员。</div>
                    </div>
                    <div class="form-field" style="margin-bottom:18px;">
                        <label class="label" for="api_ip_whitelist">IP 白名单</label>
                        <textarea class="textarea" id="api_ip_whitelist" name="api_ip_whitelist" rows="3" placeholder="每行一个 IP，留空表示不限制"><?= e($settings['api_ip_whitelist'] ?? '') ?></textarea>
                        <div class="field-hint">强烈建议填写财务系统服务器的出口 IP，防止密钥泄露后被滥用。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="cron_token">监控任务 Token</label>
                        <div class="input-group">
                            <input class="input mono" type="text" id="cron_token" name="cron_token" value="<?= e($settings['cron_token'] ?? '') ?>" placeholder="用于 cron.php 的调用凭证">
                            <button class="btn btn-ghost" type="button" data-generate-password="#cron_token"><?= icon('refresh', 14) ?> 生成</button>
                        </div>
                        <div class="field-hint">宝塔计划任务地址：<code><?= e($cronUrl) ?></code></div>
                    </div>
                </div>
                <div class="panel-foot" style="display:flex; gap:10px;">
                    <button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> 保存 API 设置</button>
                    <button class="btn btn-ghost" type="submit" formaction="<?= url('/admin/settings/api-key') ?>" formmethod="post" onclick="return confirm('重新生成后旧密钥立即失效，财务系统需同步更新。确定继续吗？')"><?= icon('refresh', 15) ?> 重新生成密钥</button>
                </div>
            </form>
        </div>
        <div class="flex-col gap-16">
            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">接口地址</div></div></div>
                <div class="panel-body">
                    <div class="label">MNBT 兼容接口</div>
                    <div class="copy-field"><code><?= e($endpoint) ?></code><button class="copy-btn" type="button" data-copy="<?= e($endpoint) ?>"><?= icon('copy', 14) ?></button></div>
                    <div class="label" style="margin-top:16px;">监控任务（推荐）</div>
                    <div class="copy-field"><code><?= e($cronUrl) ?>&task=all</code><button class="copy-btn" type="button" data-copy="<?= e($cronUrl) ?>&task=all"><?= icon('copy', 14) ?></button></div>
                    <div class="label" style="margin-top:16px;">兼容 MNBT 的监控链接</div>
                    <div class="copy-field"><code><?= e(app_url()) ?>/jk.php?my=<?= e($settings['api_key'] ?? '') ?>&gn=web</code><button class="copy-btn" type="button" data-copy="<?= e(app_url()) ?>/jk.php?my=<?= e($settings['api_key'] ?? '') ?>&gn=web"><?= icon('copy', 14) ?></button></div>
                </div>
            </div>
            <div class="panel">
                <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">对接文档</div></div></div>
                <div class="panel-body">
                    <p class="text-sm muted" style="line-height:1.8;">接口与 MNBT V1.79 完全兼容，可直接使用现有的魔方财务插件与 ProKVM 模块。详细的参数说明与配置示例请查看对接文档。</p>
                    <a class="btn btn-soft btn-block" style="margin-top:14px;" href="<?= url('/admin/integration') ?>"><?= icon('book', 15) ?> 打开对接文档</a>
                </div>
            </div>
        </div>
    </div>
<?php elseif ($tab === 'provisioning'): ?>
    <div class="grid-2" style="grid-template-columns: minmax(0, 1.4fr) minmax(300px, .8fr); align-items: start;">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">开通默认值</div><div class="panel-sub">影响新主机的默认参数与客户面板显示</div></div></div>
            <form action="<?= url('/admin/settings/provisioning') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-grid">
                        <div class="form-field">
                            <label class="label" for="default_php">默认 PHP 版本</label>
                            <select class="select" id="default_php" name="default_php">
                                <?php foreach ($phpVersions as $version): ?>
                                    <option value="<?= e($version) ?>" <?= (string) ($settings['default_php'] ?? '8.2') === (string) $version ? 'selected' : '' ?>>PHP <?= e($version) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="form-field">
                            <label class="label" for="expiry_notice_days">到期提醒天数</label>
                            <input class="input" type="number" id="expiry_notice_days" name="expiry_notice_days" value="<?= e($settings['expiry_notice_days'] ?? 7) ?>" min="1">
                            <div class="field-hint">后台仪表盘与顶部提醒会展示该周期内到期的主机。</div>
                        </div>
                        <div class="form-field full">
                            <label class="label" for="php_versions">可用 PHP 版本列表</label>
                            <input class="input" type="text" id="php_versions" name="php_versions" value="<?= e($settings['php_versions'] ?? '7.4,8.0,8.1,8.2,8.3') ?>">
                            <div class="field-hint">逗号分隔。客户面板与开通表单会展示这些版本。</div>
                        </div>
                        <div class="form-field full">
                            <label class="label" for="phpmyadmin_url">phpMyAdmin 地址</label>
                            <input class="input" type="url" id="phpmyadmin_url" name="phpmyadmin_url" value="<?= e($settings['phpmyadmin_url'] ?? '') ?>" placeholder="例如 https://pma.example.com">
                            <div class="field-hint">填写后，客户数据库页面会显示「打开 phpMyAdmin」按钮。留空则隐藏。</div>
                        </div>
                    </div>
                </div>
                <div class="panel-foot"><button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> 保存开通设置</button></div>
            </form>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">监控任务说明</div></div></div>
            <div class="panel-body">
                <div class="timeline">
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">网页空间统计</div><div class="timeline-meta">每 10 分钟执行一次，超过配额自动暂停站点与 FTP。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">数据库空间统计</div><div class="timeline-meta">读取宝塔数据库大小，超过配额时同样暂停主机。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">流量统计</div><div class="timeline-meta">解析站点访问日志，累计当月流量；每月 1 日清零。</div></div>
                    <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">到期检查</div><div class="timeline-meta">每天执行一次，自动暂停已过期主机。</div></div>
                </div>
                <div class="alert alert-info" style="margin-top:16px; margin-bottom:0;"><?= icon('info', 15) ?><span>请在宝塔计划任务中配置 <code>curl</code> 定时访问监控地址，推荐 10 分钟执行一次。</span></div>
            </div>
        </div>
    </div>
<?php else: ?>
    <div class="grid-2" style="grid-template-columns: minmax(0, 1.4fr) minmax(300px, .8fr); align-items: start;">
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">登录安全</div><div class="panel-sub">保护管理后台与客户面板</div></div></div>
            <form action="<?= url('/admin/settings/security') ?>" method="post">
                <?= csrf_field() ?>
                <div class="panel-body">
                    <div class="form-field" style="margin-bottom:18px;">
                        <label class="switch">
                            <input type="checkbox" name="login_captcha" value="1" <?= setting_bool('login_captcha') ? 'checked' : '' ?>>
                            <span class="switch-track"></span>
                            <span>开启登录算术验证码</span>
                        </label>
                        <div class="field-hint" style="margin-left:48px;">建议在公网环境开启；同一账号 15 分钟内失败 8 次会自动锁定。</div>
                    </div>
                    <div class="divider"></div>
                    <div class="detail-list">
                        <div class="detail-item"><div class="label-text">密码存储</div><div class="value">bcrypt 哈希</div></div>
                        <div class="detail-item"><div class="label-text">主机密码</div><div class="value">AES-256-GCM 加密</div></div>
                        <div class="detail-item"><div class="label-text">CSRF 防护</div><div class="value">全部表单启用</div></div>
                        <div class="detail-item"><div class="label-text">登录限流</div><div class="value">已启用</div></div>
                    </div>
                    <div class="alert alert-warning" style="margin-top:18px; margin-bottom:0;"><?= icon('alert', 15) ?><span>请务必修改默认管理员密码，并及时备份 <code>.env</code> 中的 APP_KEY；丢失后将无法解密主机密码。</span></div>
                </div>
                <div class="panel-foot"><button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> 保存安全设置</button></div>
            </form>
        </div>
        <div class="panel">
            <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">运行环境</div></div></div>
            <div class="panel-body">
                <div class="detail-list" style="grid-template-columns:1fr;">
                    <div class="detail-item"><div class="label-text">面板版本</div><div class="value">SkyLark <?= e(\App\Core\App::VERSION) ?> · <?= e(\App\Core\App::EDITION) ?></div></div>
                    <div class="detail-item"><div class="label-text">最后维护日期</div><div class="value"><?= e(\App\Core\App::RELEASE_DATE) ?> · <?= e(\App\Core\App::TEAM) ?></div></div>
                    <div class="detail-item"><div class="label-text">PHP 版本</div><div class="value"><?= e(PHP_VERSION) ?></div></div>
                    <div class="detail-item"><div class="label-text">数据库</div><div class="value"><?= e(strtoupper(\App\Core\Database::driver())) ?></div></div>
                    <div class="detail-item"><div class="label-text">时区</div><div class="value"><?= e(date_default_timezone_get()) ?></div></div>
                    <div class="detail-item"><div class="label-text">服务器时间</div><div class="value"><?= e(now()) ?></div></div>
                    <div class="detail-item"><div class="label-text">服务状态页</div><div class="value"><a href="<?= e(app_url()) ?>/status" target="_blank" rel="noopener">/status</a></div></div>
                    <div class="detail-item" style="border-bottom:0;"><div class="label-text">检查更新</div><div class="value"><a href="<?= url('/admin/update') ?>"><?= \App\Core\App::REPOSITORY ?></a></div></div>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>
