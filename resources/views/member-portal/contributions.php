<?php require view_path('member-portal/partials/monthly-due-banner.php'); ?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">My Contributions</h1>
        <p class="small-muted mb-0">Every payment is allocated in order: monthly dues first, then any registration fee, then unpaid loans, and the remaining balance stays as savings.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Total paid in</div>
            <p class="metric-value"><?= e(format_money($summary['total_paid_in'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Charges covered</div>
            <p class="metric-value"><?= e(format_money($summary['charges_covered'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Loan reduced</div>
            <p class="metric-value"><?= e(format_money($summary['loan_applied'])) ?></p>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="metric-card">
            <div class="metric-label">Savings balance</div>
            <p class="metric-value"><?= e(format_money($snapshot['savings_balance'])) ?></p>
        </div>
    </div>
</div>

<div class="app-card">
    <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
        <div class="section-title mb-0">Contribution history</div>
        <a class="btn btn-sm btn-primary mpesa-button" href="<?= e(url('member-portal/pay')) ?>">
            <img class="mpesa-logo mpesa-logo--button" src="<?= e(asset('assets/images/mpesa-logo.png')) ?>" alt="M-Pesa">
            <span>Pay now</span>
        </a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Schedule</th>
                    <th>Payment</th>
                    <th class="text-end">Due covered</th>
                    <th class="text-end">Reg fee</th>
                    <th class="text-end">Loan applied</th>
                    <th class="text-end">Savings</th>
                    <th>Reference</th>
                    <th class="text-end">Amount</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($contributions as $contribution): ?>
                    <tr>
                        <td><?= e(format_date($contribution['contribution_date'])) ?></td>
                        <td><span class="badge text-bg-light"><?= e($contribution['schedule_type']) ?></span></td>
                        <td><?= e(ucfirst($contribution['payment_method'])) ?></td>
                        <td class="text-end"><?= e(format_money($contribution['due_covered_amount'] ?? 0)) ?></td>
                        <td class="text-end"><?= e(format_money($contribution['registration_fee_applied_amount'] ?? 0)) ?></td>
                        <td class="text-end"><?= e(format_money($contribution['loan_applied_amount'] ?? 0)) ?></td>
                        <td class="text-end"><?= e(format_money($contribution['savings_applied_amount'] ?? 0)) ?></td>
                        <td><?= e($contribution['reference_no'] ?: '-') ?></td>
                        <td class="text-end fw-semibold"><?= e(format_money($contribution['amount'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($contributions)): ?>
                    <tr>
                        <td colspan="9" class="text-center small-muted py-4">No contributions have been recorded on your member account yet.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
