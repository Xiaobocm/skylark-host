<?php
$tabs = ['audit' => '操作审计', 'api' => 'API 调用'];
?>
<div class="panel">
    <div class="filter-bar" style="justify-content:space-between;">
        <div class="tabs" style="margin:0; border:0;">
            <?php foreach ($tabs as $key => $label): ?>
                <a class="tab <?= $tab === $key ? 'is-active' : '' ?>" href="<?= url('/admin/logs?tab=' . $key . ($query !== '' ? '&q=' . rawurlencode($query) : '')) ?>"><?= e($label) ?></a>
            <?php endforeach; ?>
        </div>
        <form method="get" action="<?= url('/admin/logs') ?>" class="flex gap-8" style="flex:1; justify-content:flex-end;">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <div class="search-field" style="max-width:300px;">
                <?= icon('search', 16) ?>
                <input class="input" type="search" name="q" value="<?= e($query) ?>" placeholder="<?= $tab === 'api' ? '搜索动作、主机、节点…' : '搜索操作人、内容…' ?>">
            </div>
            <button class="btn btn-ghost btn-sm" type="submit">搜索</button>
        </form>
    </div>

    <?php if ($tab === 'audit'): ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>时间</th><th>操作人</th><th>动作</th><th>内容</th><th>对象</th><th>IP</th></tr></thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="6"><div class="table-empty">暂无操作记录</div></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-xs muted nowrap"><?= e($row['created_at']) ?></td>
                            <td>
                                <div class="flex items-center gap-8">
                                    <span class="avatar avatar-sm" style="width:24px;height:24px;font-size:10px;"><?= e(initials($row['actor'])) ?></span>
                                    <span><?= e($row['actor']) ?></span>
                                    <span class="badge badge-neutral" style="height:20px;font-size:10px;"><?= e($row['actor_type']) ?></span>
                                </div>
                            </td>
                            <td><span class="mono text-xs"><?= e($row['action']) ?></span></td>
                            <td><?= e($row['summary']) ?></td>
                            <td class="mono text-xs muted"><?= e($row['target'] ?: '—') ?></td>
                            <td class="mono text-xs muted"><?= e($row['ip']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>时间</th><th>节点</th><th>动作</th><th>主机账号</th><th>结果</th><th>IP</th><th></th></tr></thead>
                <tbody>
                <?php if ($rows === []): ?>
                    <tr><td colspan="7"><div class="table-empty">暂无 API 调用记录</div></td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <td class="text-xs muted nowrap"><?= e($row['created_at']) ?></td>
                            <td><span class="badge badge-neutral"><?= e($row['server_code'] ?: '—') ?></span></td>
                            <td><span class="mono text-xs"><?= e($row['action']) ?></span></td>
                            <td class="mono text-xs"><?= e($row['username'] ?: '—') ?></td>
                            <td>
                                <span class="badge <?= (int) $row['code'] === 200 ? 'badge-success' : 'badge-danger' ?>"><?= (int) $row['code'] ?></span>
                                <div class="cell-sub"><?= e(truncate($row['message'], 46)) ?></div>
                            </td>
                            <td class="mono text-xs muted"><?= e($row['ip']) ?></td>
                            <td>
                                <?php $payload = json_decode((string) $row['request'], true); ?>
                                <?php if (is_array($payload)): ?>
                                    <details>
                                        <summary class="text-xs" style="cursor:pointer; color:var(--brand);">参数</summary>
                                        <pre class="code-block" style="margin-top:8px; max-width:420px;"><?= e(json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>
                                    </details>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?= pager($pagination) ?>
</div>
