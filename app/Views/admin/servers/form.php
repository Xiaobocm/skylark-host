<?php
$isEdit = $server !== null;
$action = $isEdit ? url('/admin/servers/' . $server['id']) : url('/admin/servers');
$value = static function (string $key, mixed $default = '') use ($server) {
    return old($key, $server[$key] ?? $default);
};
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.7fr) minmax(280px, .8fr); align-items: start;">
    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy">
                <div class="panel-title"><?= $isEdit ? '节点配置' : '接入新的宝塔面板' ?></div>
                <div class="panel-sub">填写宝塔面板地址与 API 密钥，保存后建议执行一次连接测试</div>
            </div>
        </div>
        <form action="<?= $action ?>" method="post">
            <div class="panel-body">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="form-field">
                        <label class="label" for="name">节点名称 <span class="req">*</span></label>
                        <input class="input" type="text" id="name" name="name" value="<?= e($value('name')) ?>" placeholder="例如：香港 CN2 · 节点一" required>
                        <div class="field-hint">仅用于后台识别，不会显示给客户。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="code">节点代号 <span class="req">*</span></label>
                        <input class="input mono" type="text" id="code" name="code" value="<?= e($value('code')) ?>" placeholder="hk-01" required>
                        <div class="field-hint">即 MNBT 的「宝塔代号 / mn_bh」，财务系统配置时填写此值。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="host">面板地址 <span class="req">*</span></label>
                        <input class="input" type="text" id="host" name="host" value="<?= e($value('host')) ?>" placeholder="1.2.3.4 或 panel.example.com" required>
                        <div class="field-hint">不要填写 http:// 前缀，协议由下方 HTTPS 开关控制。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="port">面板端口 <span class="req">*</span></label>
                        <input class="input" type="number" id="port" name="port" value="<?= e($value('port', 8888)) ?>" placeholder="8888" min="1" max="65535" required>
                    </div>
                    <div class="form-field full">
                        <label class="label" for="api_key">宝塔 API 密钥 <span class="req">*</span></label>
                        <div class="pw-wrap">
                            <input class="input mono" type="password" id="api_key" name="api_key" value="<?= $isEdit ? '' : e($value('api_key')) ?>" placeholder="<?= $isEdit ? '留空表示不修改现有密钥' : '在宝塔面板 → 设置 → API 接口中获取' ?>" <?= $isEdit ? '' : 'required' ?>>
                            <button type="button" class="pw-toggle" data-toggle-password="#api_key" aria-label="显示密钥"><?= icon('eye', 15) ?></button>
                        </div>
                        <div class="field-hint">请确保宝塔面板已开启 API，并将本系统服务器 IP 加入白名单。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="os_type">操作系统</label>
                        <select class="select" id="os_type" name="os_type">
                            <option value="linux" <?= $value('os_type', 'linux') === 'linux' ? 'selected' : '' ?>>Linux（宝塔 Linux 面板）</option>
                            <option value="windows" <?= $value('os_type') === 'windows' ? 'selected' : '' ?>>Windows（宝塔 Windows 面板）</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="site_root">网站根目录 <span class="req">*</span></label>
                        <input class="input mono" type="text" id="site_root" name="site_root" value="<?= e($value('site_root', '/www/wwwroot')) ?>" placeholder="/www/wwwroot" required>
                        <div class="field-hint">Linux 一般是 /www/wwwroot，Windows 一般是 D:/wwwroot。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="default_php">默认 PHP 版本</label>
                        <select class="select" id="default_php" name="default_php">
                            <?php foreach ($phpVersions as $version): ?>
                                <option value="<?= e($version) ?>" <?= (string) $value('default_php', '8.2') === (string) $version ? 'selected' : '' ?>>PHP <?= e($version) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="ftp_host">FTP 连接地址</label>
                        <input class="input" type="text" id="ftp_host" name="ftp_host" value="<?= e($value('ftp_host')) ?>" placeholder="留空则使用面板地址">
                        <div class="field-hint">客户面板展示的 FTP 主机地址，可按节点填写独立 IP。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="domain_suffix">默认域名后缀</label>
                        <input class="input" type="text" id="domain_suffix" name="domain_suffix" value="<?= e($value('domain_suffix')) ?>" placeholder="例如：hk.example.com">
                        <div class="field-hint">API 开通无独立域名时，自动生成 <code>站点名.后缀</code>；留空使用 skylark.local。</div>
                    </div>
                    <div class="form-field">
                        <label class="label">安全访问</label>
                        <label class="switch">
                            <input type="checkbox" name="secure" value="1" <?= (string) $value('secure', '0') === '1' ? 'checked' : '' ?>>
                            <span class="switch-track"></span>
                            <span>使用 HTTPS 访问宝塔面板</span>
                        </label>
                    </div>
                    <div class="form-field">
                        <label class="label" for="status">节点状态</label>
                        <select class="select" id="status" name="status">
                            <option value="active" <?= $value('status', 'active') === 'active' ? 'selected' : '' ?>>启用（可开通主机）</option>
                            <option value="disabled" <?= $value('status') === 'disabled' ? 'selected' : '' ?>>停用</option>
                        </select>
                    </div>
                    <div class="form-field full">
                        <label class="label" for="remark">备注</label>
                        <input class="input" type="text" id="remark" name="remark" value="<?= e($value('remark')) ?>" placeholder="例如：2 核 4G / 100Mbps / 香港 BGP">
                    </div>
                    <?php if ($isEdit): ?>
                        <div class="form-field full">
                            <label class="label" for="call_key">节点调用密钥（财务系统使用）</label>
                            <div class="input-group">
                                <input class="input mono" type="text" id="call_key" name="call_key" value="<?= e($server['call_key']) ?>" readonly>
                                <button type="button" class="btn btn-ghost" data-copy-target="#call_key" data-copy=""><?= icon('copy', 15) ?> 复制</button>
                            </div>
                            <div class="field-hint">魔方财务 / ProKVM 的「用户名 / 哈希密码」填写该值。可在节点详情页重置。</div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="panel-foot" style="display:flex; gap:10px;">
                <button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> <?= $isEdit ? '保存配置' : '添加节点' ?></button>
                <a class="btn btn-ghost" href="<?= $isEdit ? url('/admin/servers/' . $server['id']) : url('/admin/servers') ?>">取消</a>
            </div>
        </form>
    </div>

    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy">
                <div class="panel-title">接入步骤</div>
                <div class="panel-sub">约 2 分钟完成</div>
            </div>
        </div>
        <div class="panel-body">
            <div class="timeline">
                <div class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div class="timeline-title">1. 宝塔面板开启 API</div>
                    <div class="timeline-meta">登录宝塔 → 面板设置 → 开启「API 接口」，记录接口密钥。</div>
                </div>
                <div class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div class="timeline-title">2. 放行本系统 IP</div>
                    <div class="timeline-meta">在宝塔 API 白名单中加入本系统所在服务器的公网 IP。</div>
                </div>
                <div class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div class="timeline-title">3. 填写并测试</div>
                    <div class="timeline-meta">保存节点后点击「测试连接」，确认 PHP 版本与站点目录可读。</div>
                </div>
                <div class="timeline-item">
                    <span class="timeline-dot"></span>
                    <div class="timeline-title">4. 对接财务系统</div>
                    <div class="timeline-meta">在「对接文档」中复制节点代号与调用密钥，填入魔方财务或 ProKVM。</div>
                </div>
            </div>
            <div class="divider"></div>
            <div class="alert alert-info" style="margin-bottom:0;">
                <?= icon('info', 15) ?>
                <span>建议为每个节点设置唯一的默认域名后缀，方便客户直接访问与排查。</span>
            </div>
        </div>
    </div>
</div>
