<?php
$role = $role ?? 'client';
$captcha = $captcha ?? null;
$isAdmin = $role === 'admin';
?>
<div class="auth-body">
    <div class="auth-shell">
        <div class="auth-brand">
            <div class="flex items-center gap-12">
                <span class="brand-mark"><?= icon('layers', 24) ?></span>
                <span>
                    <span class="auth-brand-name" style="display:block;"><?= e(setting('site_name', 'SkyLark')) ?></span>
                    <span class="auth-brand-sub">Cloud Hosting Panel</span>
                </span>
            </div>

            <div class="auth-headline">
                让每一台宝塔面板<br><span>都成为可售卖的云</span>
            </div>
            <p class="auth-lead">
                从节点接入、主机开通到资源监控，一套系统完成虚拟主机的全生命周期管理。
            </p>

            <div class="auth-features">
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('server', 15) ?></span>
                    <span>多宝塔节点统一纳管，支持 Linux / Windows</span>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('key', 15) ?></span>
                    <span>完整兼容魔方财务、ProKVM 的 MNBT 对接接口</span>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('activity', 15) ?></span>
                    <span>空间、数据库与流量实时监控，超限自动处理</span>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('sparkles', 15) ?></span>
                    <span>清爽现代的客户面板，文件 / 数据库 / SSL 一站管理</span>
                </div>
            </div>

            <div class="auth-legal">
                <?= e(setting('footer_text', 'SkyLark Host')) ?> · v<?= e(\App\Core\App::VERSION) ?>
            </div>
        </div>

        <div class="auth-panel">
            <div class="auth-panel-inner">
                <div class="auth-tabs">
                    <a class="auth-tab <?= !$isAdmin ? 'is-active' : '' ?>" href="<?= url('/login?role=client') ?>"><?= !$isAdmin ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><path d="m5 12.5 4.5 4.5L19 6.5"/></svg>' : '' ?>客户面板</a>
                    <a class="auth-tab <?= $isAdmin ? 'is-active' : '' ?>" href="<?= url('/login?role=admin') ?>"><?= $isAdmin ? '<svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" style="vertical-align:-2px;margin-right:5px;"><path d="m5 12.5 4.5 4.5L19 6.5"/></svg>' : '' ?>管理后台</a>
                </div>

                <h1 class="auth-title"><?= $isAdmin ? '管理员登录' : '欢迎回来' ?></h1>
                <p class="auth-sub">
                    <?= $isAdmin ? '请使用管理员账号登录系统后台' : '登录后即可管理您的虚拟主机、域名与资源' ?>
                </p>

                <form class="auth-form" action="<?= url('/login') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="role" value="<?= e($role) ?>">
                    <div class="form-field">
                        <label class="label" for="username"><?= $isAdmin ? '管理员账号' : '主机账号' ?></label>
                        <div class="input-icon-wrap">
                            <?= icon('user', 16) ?>
                            <input class="input" type="text" id="username" name="username" value="<?= e(old('username')) ?>" placeholder="<?= $isAdmin ? '请输入管理员账号' : '请输入开通时设置的主机账号' ?>" autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="password">登录密码</label>
                        <div class="pw-wrap">
                            <input class="input" type="password" id="password" name="password" placeholder="请输入登录密码" autocomplete="current-password" required>
                            <button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="显示密码"><?= icon('eye', 16) ?></button>
                        </div>
                    </div>
                    <?php if ($captcha !== null): ?>
                        <div class="form-field">
                            <label class="label" for="captcha">安全验证</label>
                            <div class="auth-captcha">
                                <span class="captcha-box"><?= e($captcha) ?> = ?</span>
                                <input class="input" type="number" id="captcha" name="captcha" placeholder="请输入答案" required>
                            </div>
                        </div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary btn-block btn-lg"><?= icon('logout', 17) ?> 登录<?= $isAdmin ? '管理后台' : '客户面板' ?></button>
                </form>

                <div class="auth-footer">
                    <?php if (setting('support_contact')): ?>
                        遇到问题？联系服务商：<?= e(setting('support_contact')) ?><br>
                    <?php endif; ?>
                    <?= e(setting('site_name', 'SkyLark')) ?> · 安全登录入口
                </div>
            </div>
        </div>
    </div>
</div>
