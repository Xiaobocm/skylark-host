<?php
$isEdit = $plan !== null;
$action = $isEdit ? url('/admin/plans/' . $plan['id']) : url('/admin/plans');
$value = static function (string $key, mixed $default = '') use ($plan) {
    return old($key, $plan[$key] ?? $default);
};
?>
<div class="grid-2" style="grid-template-columns: minmax(0, 1.5fr) minmax(280px, .8fr); align-items: start;">
    <div class="panel">
        <div class="panel-head">
            <div class="panel-head-copy">
                <div class="panel-title"><?= $isEdit ? '编辑套餐' : '新建套餐' ?></div>
                <div class="panel-sub">套餐仅用于快速带出配额，不会限制主机实际开通参数</div>
            </div>
        </div>
        <form action="<?= $action ?>" method="post">
            <?= csrf_field() ?>
            <div class="panel-body">
                <div class="form-grid">
                    <div class="form-field full">
                        <label class="label" for="name">套餐名称 <span class="req">*</span></label>
                        <input class="input" type="text" id="name" name="name" value="<?= e($value('name')) ?>" placeholder="例如：入门型 · 香港 CN2" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="server_id">默认节点</label>
                        <select class="select" id="server_id" name="server_id">
                            <option value="">不指定 / 开通时选择</option>
                            <?php foreach ($servers as $server): ?>
                                <option value="<?= (int) $server['id'] ?>" <?= (string) $value('server_id') === (string) $server['id'] ? 'selected' : '' ?>><?= e($server['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="php_version">默认 PHP</label>
                        <select class="select" id="php_version" name="php_version">
                            <option value="">节点默认</option>
                            <?php foreach ($phpVersions as $version): ?>
                                <option value="<?= e($version) ?>" <?= (string) $value('php_version') === (string) $version ? 'selected' : '' ?>>PHP <?= e($version) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="web_mb">网页空间（MB） <span class="req">*</span></label>
                        <input class="input" type="number" id="web_mb" name="web_mb" value="<?= e($value('web_mb', 1024)) ?>" min="0" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="db_mb">数据库空间（MB） <span class="req">*</span></label>
                        <input class="input" type="number" id="db_mb" name="db_mb" value="<?= e($value('db_mb', 256)) ?>" min="0" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="traffic_gb">月流量（GB） <span class="req">*</span></label>
                        <input class="input" type="number" id="traffic_gb" name="traffic_gb" value="<?= e($value('traffic_gb', 50)) ?>" min="0" required>
                    </div>
                    <div class="form-field">
                        <label class="label" for="domain_limit">域名数量</label>
                        <input class="input" type="number" id="domain_limit" name="domain_limit" value="<?= e($value('domain_limit', 5)) ?>" min="0">
                        <div class="field-hint">0 表示不限制。</div>
                    </div>
                    <div class="form-field">
                        <label class="label" for="price">价格</label>
                        <input class="input" type="number" id="price" name="price" value="<?= e($value('price', '0.00')) ?>" min="0" step="0.01">
                    </div>
                    <div class="form-field">
                        <label class="label" for="cycle">计费周期</label>
                        <select class="select" id="cycle" name="cycle">
                            <option value="month" <?= $value('cycle', 'month') === 'month' ? 'selected' : '' ?>>月付</option>
                            <option value="quarter" <?= $value('cycle') === 'quarter' ? 'selected' : '' ?>>季付</option>
                            <option value="year" <?= $value('cycle') === 'year' ? 'selected' : '' ?>>年付</option>
                        </select>
                    </div>
                    <div class="form-field">
                        <label class="label" for="sort">排序</label>
                        <input class="input" type="number" id="sort" name="sort" value="<?= e($value('sort', 0)) ?>">
                    </div>
                    <div class="form-field">
                        <label class="label">销售状态</label>
                        <label class="switch">
                            <input type="checkbox" name="status" value="1" <?= (string) $value('status', '1') === '1' ? 'checked' : '' ?>>
                            <span class="switch-track"></span>
                            <span>在售（可用于开通）</span>
                        </label>
                    </div>
                    <div class="form-field full">
                        <label class="label" for="description">套餐描述</label>
                        <input class="input" type="text" id="description" name="description" value="<?= e($value('description')) ?>" placeholder="一句话描述，例如：适合个人博客与小型企业站">
                    </div>
                    <div class="form-field full">
                        <label class="label" for="features">权益说明</label>
                        <textarea class="textarea" id="features" name="features" rows="4" placeholder="每行一条，例如：&#10;免费 SSL 证书&#10;每日自动备份&#10;7×24 工单支持"><?= e($value('features')) ?></textarea>
                    </div>
                </div>
            </div>
            <div class="panel-foot" style="display:flex; gap:10px;">
                <button class="btn btn-primary" type="submit"><?= icon('check', 16) ?> <?= $isEdit ? '保存套餐' : '创建套餐' ?></button>
                <a class="btn btn-ghost" href="<?= url('/admin/plans') ?>">取消</a>
            </div>
        </form>
    </div>
    <div class="panel">
        <div class="panel-head"><div class="panel-head-copy"><div class="panel-title">套餐建议</div></div></div>
        <div class="panel-body">
            <div class="timeline">
                <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">按场景分层</div><div class="timeline-meta">建议设置入门、标准、专业三档，分别对应博客、企业站与电商。</div></div>
                <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">资源留有余量</div><div class="timeline-meta">网页空间按实际需求的 1.5 倍配置，避免监控频繁暂停。</div></div>
                <div class="timeline-item"><span class="timeline-dot"></span><div class="timeline-title">与财务系统对齐</div><div class="timeline-meta">魔方财务中的产品配额以插件配置为准，套餐用于本地面板开通。</div></div>
            </div>
            <div class="divider"></div>
            <div class="alert alert-info" style="margin-bottom:0;"><?= icon('info', 15) ?><span>本系统不处理在线支付，订单与收款由魔方财务 / ProKVM 完成，面板只负责交付。</span></div>
        </div>
    </div>
</div>
