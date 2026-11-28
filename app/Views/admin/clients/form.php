<?php
$isEdit = $client !== null;
$action = $isEdit ? url('/admin/clients/' . $client['id']) : url('/admin/clients');
$value = static function (string $key, mixed $default = '') use ($client) {
    return old($key, $client[$key] ?? $default);
};
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(280px, .8fr); align-items: start;">
    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy">
                <div class="panel-title"><?= $isEdit ? '编辑客户资料' : '新建客户' ?></div>
                <div class="panel-sub">客户可使用该账号登录客户面板，管理其名下所有主机</div>
            </div>
        </div>
        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="form-field">
                        <label class="label" for="username">登录账号 <span class="req">*</span></label>
                        <input class="input" type="text" id="username" name="username" value="<?= e($value('username')) ?>" placeholder="例如 example.com" required>
                        <div class="field-hint">支持字母、数字、点、下划线与短横线。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="password">登录密码 <?= $isEdit ? '' : '<span class="req">*</span>' ?></label>
                        <div class="input-group">
                            <input class="input" type="text" id="password" name="password" placeholder="<?= $isEdit ? '留空表示不修改密码' : '至少 6 位' ?>" <?= $isEdit ? '' : 'minlength="6" required' ?>>
                            <button class="btn btn-ghost" type="button" data-generate-password="#password"><?= icon('refresh', 14) ?> 随机</button>
                        </div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="name">客户名称</label>
                        <input class="input" type="text" id="name" name="name" value="<?= e($value('name')) ?>" placeholder="例如：张三 / 某某科技">
                    </div>
                    <div class="form-field">
                        <label class="label" for="email">邮箱</label>
                        <input class="input" type="email" id="email" name="email" value="<?= e($value('email')) ?>" placeholder="用于接收通知">
                    </div>
                    <div class="form-field">
                        <label class="label" for="phone">手机号</label>
                        <input class="input" type="text" id="phone" name="phone" value="<?= e($value('phone')) ?>" placeholder="选填">
                    </div>
                    <div class="form-field">
                        <label class="label">账号状态</label>
                        <label class="switch">
                            <input type="checkbox" name="status" value="1" <?= (string) $value('status', '1') === '1' ? 'checked' : '' ?>>
                            <span class="switch-track"></span>
                            <span>允许登录客户面板</span>
                        </label>
                    </div>
                    <div class="form-field full">
                        <label class="label" for="note">备注</label>
                        <textarea class="textarea" id="note" name="note" rows="4" placeholder="内部备注，客户不可见"><?= e($value('note')) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="panel-foot" style="display:flex; gap:10px;">
                <button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> <?= $isEdit ? '保存资料' : '创建客户' ?></button>
                <a class="btn btn-ghost" href="<?= $isEdit ? url('/admin/clients/' . $client['id']) : url('/admin/clients') ?>">取消</a>
            </div>
        </form>
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">说明</div></div></div>
        <div class="panel-body">
            <div class="alert alert-info" style="margin-bottom:14px;"><?= icon('info', 15) ?><span>通过 API 开通主机时，系统会自动使用主机账号创建客户，无需手动添加。</span></div>
            <div class="detail-list" style="grid-template-columns:1fr;">
                <div class="detail-item"><div class="label-text">客户面板入口</div><div class="value mono"><?= e(app_url()) ?>/login?role=client</div></div>
                <div class="detail-item" style="border-bottom:0;"><div class="label-text">可管理内容</div><div class="value" style="font-weight:500; line-height:1.8;">主机概览 · 网站设置 · 域名 · 文件<br>数据库 · FTP · SSL · 访问日志</div></div>
            </div>
        </div>
    </div>
</div>
