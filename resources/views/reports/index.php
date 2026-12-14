<?php
$downloadedOnLabel = date('d F Y', strtotime((string) ($visualPayload['generated_at'] ?? 'now')));
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Reports</h1>
        <p class="small-muted mb-0">Download finance reports, share the live member debt summary, and keep an export-ready view of the chama.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="app-card mb-4">
    <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3">
        <div>
            <div class="section-title mb-1">Export center</div>
            <p class="small-muted mb-0">The legacy grouped export now downloads as a WPS-friendly Excel workbook, and the visual summary stays as a simple table with the current date stamped at the top.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-dark" href="<?= e(url('reports/legacy.xls')) ?>">Download legacy Excel</a>
            <a class="btn btn-outline-dark" href="<?= e(url('reports/detailed.csv')) ?>">Download detailed CSV</a>
            <button
                class="btn btn-primary"
                type="button"
                data-report-export
                data-export-format="<?= e($preferredVisualExport) ?>"
                data-export-target="member-summary-board"
                data-export-name="<?= e($reportNamePrefix . '_MEMBER_SUMMARY') ?>"
            >
                <?= $preferredVisualExport === 'pdf' ? 'Download PDF summary' : 'Download PNG summary' ?>
            </button>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-xl-7">
        <div class="app-card chart-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
                <div>
                    <div class="section-title mb-1">Paid in vs paid out trend</div>
                    <div class="small-muted">A smooth monthly line graph for inflows and outflows so the hover follows the timeline more clearly.</div>
                </div>
                <span class="badge badge-soft rounded-pill">Line graph</span>
            </div>
            <div class="chart-card__canvas-wrap">
                <div
                    data-app-chart
                    data-chart-kind="monthly-flow"
                    data-chart-payload="<?= e(json_encode($visualPayload['charts']['monthly_flow'] ?? ['labels' => [], 'paid_in' => [], 'paid_out' => []], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                    role="img"
                    aria-label="Monthly paid in and paid out chart"
                ></div>
            </div>
        </div>
    </div>
    <div class="col-xl-5">
        <div class="app-card chart-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-2 mb-3">
                <div>
                    <div class="section-title mb-1">Member debt view</div>
                    <div class="small-muted">Compares each member's outstanding loan and any unpaid due in one chart.</div>
                </div>
                <span class="badge badge-soft rounded-pill">Sorted by debt</span>
            </div>
            <div class="chart-card__canvas-wrap chart-card__canvas-wrap--tall">
                <div
                    data-app-chart
                    data-chart-kind="member-obligations"
                    data-chart-payload="<?= e(json_encode($visualPayload['charts']['member_obligations'] ?? ['labels' => [], 'loan_balances' => [], 'due_balances' => []], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>"
                    role="img"
                    aria-label="Member obligations chart"
                ></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="app-card">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
                <div>
                    <div class="section-title mb-1">Shareable member summary</div>
                    <div class="small-muted">A simple export table with the latest member balances, debt, due, and required amounts.</div>
                </div>
                <span class="badge text-bg-light"><?= e(count($members)) ?> members</span>
            </div>

            <div class="member-summary-board" id="member-summary-board" data-report-board data-report-title="<?= e($chama['name']) ?> member summary">
                <div class="member-summary-board__meta">
                    <div class="member-summary-board__meta-title"><?= e($chama['name']) ?> Member Summary</div>
                    <div class="member-summary-board__meta-date">As at <span data-export-date><?= e($downloadedOnLabel) ?></span></div>
                </div>

                <div class="member-summary-board__header">
                    <div>NAME</div>
                    <div class="text-end">BALANCE</div>
                    <div class="text-end">DEBT</div>
                    <div class="text-end">DUE</div>
                    <div class="text-end">REQUIRED</div>
                </div>

                <?php if ($members === []): ?>
                    <div class="member-summary-board__empty">No member balances are available to include in the visual summary yet.</div>
                <?php endif; ?>

                <?php foreach ($members as $index => $member): ?>
                    <div class="member-summary-board__row <?= $index % 2 === 0 ? 'member-summary-board__row--tinted' : '' ?>">
                        <div class="member-summary-board__name">
                            <div class="fw-semibold"><?= e($member['full_name']) ?></div>
                            <div class="small-muted"><?= e(ucfirst((string) $member['status'])) ?></div>
                        </div>
                        <div class="text-end <?= e(negative_value_class($member['savings_balance'])) ?>"><?= e(number_format((float) $member['savings_balance'], 2)) ?></div>
                        <div class="text-end <?= e(negative_value_class(-1 * (float) $member['loan_outstanding_amount'])) ?>"><?= e(number_format((float) $member['loan_outstanding_amount'], 2)) ?></div>
                        <div class="text-end <?= e(negative_value_class(-1 * (float) $member['due_outstanding_amount'])) ?>"><?= e(number_format((float) $member['due_outstanding_amount'], 2)) ?></div>
                        <div class="text-end <?= e(negative_value_class(-1 * (float) $member['total_required_amount'])) ?>"><?= e(number_format((float) $member['total_required_amount'], 2)) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="app-card mb-4">
            <div class="section-title">Visual export rule</div>
            <p class="small-muted mb-2">For smaller groups the system exports a polished PNG card that is easy to share on WhatsApp or member support chats.</p>
            <p class="small-muted mb-0">When the member count grows, it automatically switches to PDF so the redesigned layout stays readable and complete.</p>
        </div>

        <div class="app-card">
            <div class="section-title">Included in the exports</div>
            <ul class="small-muted mb-0 ps-3">
                <li>Member paid-in history from contributions and manual loan repayments.</li>
                <li>Member paid-out history from loans, including the interest charged on each loan.</li>
                <li>M-Pesa or manual reference codes in the detailed CSV whenever a transaction has one.</li>
                <li>Live balances based on the current account, dues, and outstanding loan book.</li>
            </ul>
        </div>
    </div>
</div>
