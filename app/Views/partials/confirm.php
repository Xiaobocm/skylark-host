<div class="modal" id="confirm-modal" role="dialog" aria-modal="true">
    <div class="modal-backdrop"></div>
    <div class="modal-card" style="max-width: 430px;">
        <div class="modal-head">
            <div class="stat-icon amber" style="width: 42px; height: 42px; border-radius: 12px;">
                <?= icon('alert', 20) ?>
            </div>
            <div>
                <div class="modal-title" data-confirm-title>确认操作</div>
                <div class="modal-sub">此操作可能会影响正在运行的业务，请确认后继续。</div>
            </div>
            <button type="button" class="modal-close" data-modal-close aria-label="关闭"><?= icon('x', 16) ?></button>
        </div>
        <p class="muted" data-confirm-message style="font-size: 13px; line-height: 1.7;"></p>
        <div class="modal-foot">
            <button type="button" class="btn btn-ghost" data-modal-close>取消</button>
            <button type="button" class="btn btn-danger" data-confirm-submit>确认</button>
        </div>
    </div>
</div>
