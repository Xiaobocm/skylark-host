<?php
$role = $role ?? 'client';
$captcha = $captcha ?? null;
$isAdmin = $role === 'admin';
$contact = setting('support_contact', '');
?>
<div class="auth-body">
    <div class="auth-shell">
        <div class="auth-brand">
            <div class="flex items-center justify-between gap-12">
                <div class="flex items-center gap-12">
                    <span class="brand-mark"><?= icon('layers', 24) ?></span>
                    <span>
                        <span class="auth-brand-name" style="display:block;"><?= e(setting('site_name', t('brand.name'))) ?></span>
                        <span class="auth-brand-sub">CLOUD HOSTING PANEL</span>
                    </span>
                </div>
                <div class="flex items-center gap-8">
                    <button type="button" class="icon-btn" data-modal-open="#appearance-modal" aria-label="<?= t('appearance.title') ?>" title="<?= t('appearance.title') ?>" style="color:rgba(255,255,255,.82);"><?= icon('palette', 18) ?></button>
                    <?php \App\Core\View::partial('partials/lang-switch'); ?>
                </div>
            </div>

            <div class="auth-headline">
                <?= t('brand.tagline') ?>
            </div>
            <p class="auth-lead">
                <?= t('auth.lead') ?>
            </p>

            <div class="auth-features">
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('server', 15) ?></span>
                    <span><?= t('auth.feature.servers') ?></span>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('key', 15) ?></span>
                    <span><?= t('auth.feature.api') ?></span>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('activity', 15) ?></span>
                    <span><?= t('auth.feature.monitor') ?></span>
                </div>
                <div class="auth-feature">
                    <span class="auth-feature-icon"><?= icon('sparkles', 15) ?></span>
                    <span><?= t('auth.feature.panel') ?></span>
                </div>
            </div>

            <div class="auth-legal">
                <div style="margin-bottom:6px;">
                    <span class="badge badge-brand"><?= t('brand.edition.open') ?> v<?= e(\App\Core\App::VERSION) ?></span>
                    <span class="badge badge-success"><?= t('brand.free') ?></span>
                </div>
                <?= t('brand.sponsor.project') ?><br>
                <?= t('brand.release_date', ['date' => \App\Core\App::RELEASE_DATE]) ?> · <?= t('brand.team', ['team' => \App\Core\App::TEAM]) ?><br>
                <?= t('brand.upgrade', ['version' => \App\Core\App::VERSION]) ?><br>
                <a href="<?= e(\App\Core\App::REPOSITORY) ?>" target="_blank" rel="noopener"><?= t('brand.repo') ?></a>
                <?php if (setting_bool('public_status_enabled', true)): ?>
                    · <a href="<?= url('/status') ?>" target="_blank" rel="noopener"><?= t('brand.status') ?></a>
                <?php endif; ?>
            </div>
        </div>

        <div class="auth-panel">
            <div class="auth-panel-inner">
                <div class="auth-tabs">
                    <a class="auth-tab <?= !$isAdmin ? 'is-active' : '' ?>" href="<?= url('/login?role=client') ?>"><?= !$isAdmin ? icon('check', 13) . ' ' : '' ?><?= t('auth.panel.client') ?></a>
                    <a class="auth-tab <?= $isAdmin ? 'is-active' : '' ?>" href="<?= url('/login?role=admin') ?>"><?= $isAdmin ? icon('check', 13) . ' ' : '' ?><?= t('auth.panel.admin') ?></a>
                </div>

                <h1 class="auth-title"><?= $isAdmin ? t('auth.admin.title') : t('auth.client.title') ?></h1>
                <p class="auth-sub"><?= $isAdmin ? t('auth.admin.sub') : t('auth.client.sub') ?></p>

                <form class="auth-form" action="<?= url('/login') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="role" value="<?= e($role) ?>">
                    <div class="form-field">
                        <label class="label" for="username"><?= t('auth.username') ?></label>
                        <div class="input-icon-wrap">
                            <?= icon('user', 16) ?>
                            <input class="input" type="text" id="username" name="username" value="<?= e(old('username')) ?>" placeholder="<?= $isAdmin ? t('auth.username.admin.ph') : t('auth.username.client.ph') ?>" autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="password"><?= t('auth.password') ?></label>
                        <div class="pw-wrap">
                            <input class="input" type="password" id="password" name="password" placeholder="<?= t('auth.password.ph') ?>" autocomplete="current-password" required>
                            <button type="button" class="pw-toggle" data-toggle-password="#password" aria-label="<?= t('auth.show_password') ?>"><?= icon('eye', 16) ?></button>
                        </div>
                    </div>
                    <?php if ($captcha !== null): ?>
                        <div class="form-field">
                            <label class="label" for="captcha"><?= t('auth.captcha') ?></label>
                            <div class="auth-captcha">
                                <span class="captcha-box"><?= e($captcha) ?> = ?</span>
                                <input class="input" type="number" id="captcha" name="captcha" placeholder="=" required>
                            </div>
                        </div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-primary btn-block btn-lg"><?= icon('logout', 17) ?> <?= $isAdmin ? t('auth.login.admin') : t('auth.login.client') ?></button>
                </form>

                <div class="auth-footer">
                    <?php if ($contact): ?>
                        <?= t('auth.contact', ['contact' => $contact]) ?><br>
                    <?php endif; ?>
                    <?= e(setting('site_name', t('brand.name'))) ?> · <?= t('auth.secure') ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?php \App\Core\View::partial('partials/appearance'); ?>
