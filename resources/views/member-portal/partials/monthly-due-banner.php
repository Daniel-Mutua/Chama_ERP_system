<?php if (empty($dueBanner)): ?>
    <?php return; ?>
<?php endif; ?>

<div class="member-due-banner mb-4">
    <div>
        <div class="member-due-banner__eyebrow">Monthly contribution due</div>
        <div class="member-due-banner__title">
            <?= e($dueBanner['label']) ?> contribution is still due.
        </div>
        <div class="small-muted mb-0">
            Remaining this month: <?= e(format_money($dueBanner['outstanding_amount'])) ?>
        </div>
    </div>
    <a class="btn btn-sm btn-outline-dark" href="<?= e(url('member-portal/pay')) ?>">Settle now</a>
</div>
