<?php
$statementVerificationEndpoint = url('api/reports/document-verifications');
$statementDefaultTo = date('Y-m-d');
?>

<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Members</h1>
        <p class="small-muted mb-0">Add members, assign leadership roles, set any registration fee, and start billing from the month each member joins.</p>
    </div>
    <span class="badge badge-soft rounded-pill px-3 py-2"><?= e($chama['name']) ?></span>
</div>

<div class="app-card mb-4">
    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
        <div>
            <div class="section-title mb-1">Member portal access</div>
            <p class="small-muted mb-0">Active members can sign in with their registered phone number or email. Initial access and password recovery now use <?= e($temporaryPasswordHint) ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <span class="badge text-bg-success rounded-pill px-3 py-2"><?= e((string) $accessProvisioning['ready_count']) ?> ready</span>
            <span class="badge text-bg-warning rounded-pill px-3 py-2"><?= e((string) $accessProvisioning['pending_count']) ?> pending</span>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="app-card">
            <div class="section-title">Add or invite member</div>
            <form method="post" action="<?= e(url('members')) ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-12">
                    <label class="form-label" for="full_name">Full name</label>
                    <input class="form-control" id="full_name" type="text" name="full_name" value="<?= e(old('full_name')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" id="email" type="email" name="email" value="<?= e(old('email')) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="phone">Phone</label>
                    <input class="form-control" id="phone" type="text" name="phone" value="<?= e(old('phone')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="national_id">National ID</label>
                    <input class="form-control" id="national_id" type="text" name="national_id" value="<?= e(old('national_id')) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="access_role">Access role</label>
                    <select class="form-select" id="access_role" name="access_role">
                        <?php $accessRole = old('access_role', 'member'); ?>
                        <option value="admin" <?= $accessRole === 'admin' ? 'selected' : '' ?>>Admin</option>
                        <option value="treasurer" <?= $accessRole === 'treasurer' ? 'selected' : '' ?>>Treasurer</option>
                        <option value="member" <?= $accessRole === 'member' ? 'selected' : '' ?>>Member</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="group_role">Group role</label>
                    <select class="form-select" id="group_role" name="group_role">
                        <?php $groupRole = old('group_role', 'member'); ?>
                        <option value="chairperson" <?= $groupRole === 'chairperson' ? 'selected' : '' ?>>Chairperson</option>
                        <option value="treasurer" <?= $groupRole === 'treasurer' ? 'selected' : '' ?>>Treasurer</option>
                        <option value="secretary" <?= $groupRole === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                        <option value="member" <?= $groupRole === 'member' ? 'selected' : '' ?>>Member</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="status">Status</label>
                    <?php $status = old('status', 'active'); ?>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="invited" <?= $status === 'invited' ? 'selected' : '' ?>>Invited</option>
                        <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="registration_fee_required">Registration fee required</label>
                    <?php $registrationFeeRequired = old('registration_fee_required', '0'); ?>
                    <select class="form-select" id="registration_fee_required" name="registration_fee_required">
                        <option value="0" <?= $registrationFeeRequired === '0' ? 'selected' : '' ?>>No</option>
                        <option value="1" <?= $registrationFeeRequired === '1' ? 'selected' : '' ?>>Yes</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="registration_fee_amount">Registration fee amount</label>
                    <input class="form-control" id="registration_fee_amount" type="number" step="0.01" min="0" name="registration_fee_amount" value="<?= e(old('registration_fee_amount', '0')) ?>">
                    <div class="small-muted mt-1">Active members start monthly billing from their registration month.</div>
                </div>
                <div class="col-12 d-grid d-md-flex justify-content-md-end">
                    <button class="btn btn-primary" type="submit">Save member</button>
                </div>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="app-card">
            <div class="section-title">Member list</div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Access</th>
                            <th>Status</th>
                            <th class="text-end">Amount Due</th>
                            <th class="text-end">Loan Balance</th>
                            <th>Contact</th>
                            <th>Portal</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($members as $member): ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold"><?= e($member['full_name']) ?></div>
                                    <div class="small-muted">
                                        <?= e(ucfirst($member['group_role'])) ?>
                                        <?php if (!empty($member['joined_at'])): ?>
                                            | Joined <?= e(format_date($member['joined_at'], 'd M Y')) ?>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ((float) ($member['registration_fee_outstanding_amount'] ?? 0) > 0): ?>
                                        <div class="small-muted">Registration fee due <?= e(format_money($member['registration_fee_outstanding_amount'])) ?></div>
                                    <?php elseif ((float) ($member['registration_fee_amount'] ?? 0) > 0): ?>
                                        <div class="small-muted">Registration fee set at <?= e(format_money($member['registration_fee_amount'])) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e(ucfirst($member['access_role'])) ?></td>
                                <td><span class="badge text-bg-light"><?= e($member['status']) ?></span></td>
                                <td class="text-end <?= e(negative_value_class(-1 * (float) ($member['due_outstanding_amount'] ?? 0))) ?>"><?= e(format_money($member['due_outstanding_amount'] ?? 0)) ?></td>
                                <td class="text-end <?= e(negative_value_class(-1 * (float) ($member['loan_outstanding_amount'] ?? 0))) ?>"><?= e(format_money($member['loan_outstanding_amount'] ?? 0)) ?></td>
                                <td>
                                    <div><?= e($member['email']) ?></div>
                                    <div class="small-muted"><?= e($member['phone'] ?: 'No phone') ?></div>
                                </td>
                                <td>
                                    <?php if (!empty($member['user_id'])): ?>
                                        <span class="badge text-bg-success">Ready</span>
                                        <div class="small-muted mt-1"><?= e($member['phone'] ?: $member['email']) ?></div>
                                        <form method="post" action="<?= e(url('members/' . $member['id'] . '/issue-reset')) ?>" class="mt-2">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-dark" type="submit">Issue reset token</button>
                                        </form>
                                    <?php else: ?>
                                        <span class="badge text-bg-warning">Pending</span>
                                        <div class="small-muted mt-1">Save valid contact details, then issue a reset token after the portal account is prepared.</div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-2">
                                        <button
                                            class="btn btn-sm btn-outline-dark"
                                            type="button"
                                            data-open-member-statement-modal
                                            data-member-id="<?= (int) $member['id'] ?>"
                                            data-member-name="<?= e($member['full_name']) ?>"
                                            data-member-status="<?= e(ucfirst((string) ($member['status'] ?? 'member'))) ?>"
                                            data-statement-endpoint="<?= e(url('api/members/' . $member['id'] . '/statement-report')) ?>"
                                            data-verification-endpoint="<?= e($statementVerificationEndpoint) ?>"
                                            data-statement-default-from="<?= e((string) ($member['joined_at'] ?: $statementDefaultTo)) ?>"
                                            data-statement-default-to="<?= e($statementDefaultTo) ?>"
                                            data-export-name="<?= e(strtoupper(trim(preg_replace('/[^A-Z0-9]+/', '_', strtoupper((string) $member['full_name']))) ?: 'MEMBER') . '_STATEMENT') ?>"
                                        >
                                            Statement PDF
                                        </button>
                                        <button class="btn btn-sm btn-outline-dark" type="button" data-bs-toggle="collapse" data-bs-target="#member-<?= (int) $member['id'] ?>">Edit</button>
                                    </div>
                                </td>
                            </tr>
                            <tr class="collapse" id="member-<?= (int) $member['id'] ?>">
                                <td colspan="8" class="bg-light-subtle">
                                    <form method="post" action="<?= e(url('members/' . $member['id'])) ?>" class="row g-3 p-2">
                                        <?= csrf_field() ?>
                                        <?= method_field('PUT') ?>
                                        <div class="col-md-4">
                                            <label class="form-label">Full name</label>
                                            <input class="form-control" type="text" name="full_name" value="<?= e($member['full_name']) ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Email</label>
                                            <input class="form-control" type="email" name="email" value="<?= e($member['email']) ?>" required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">Phone</label>
                                            <input class="form-control" type="text" name="phone" value="<?= e($member['phone']) ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">National ID</label>
                                            <input class="form-control" type="text" name="national_id" value="<?= e($member['national_id']) ?>">
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Access role</label>
                                            <select class="form-select" name="access_role">
                                                <option value="admin" <?= $member['access_role'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                                                <option value="treasurer" <?= $member['access_role'] === 'treasurer' ? 'selected' : '' ?>>Treasurer</option>
                                                <option value="member" <?= $member['access_role'] === 'member' ? 'selected' : '' ?>>Member</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Group role</label>
                                            <select class="form-select" name="group_role">
                                                <option value="chairperson" <?= $member['group_role'] === 'chairperson' ? 'selected' : '' ?>>Chairperson</option>
                                                <option value="treasurer" <?= $member['group_role'] === 'treasurer' ? 'selected' : '' ?>>Treasurer</option>
                                                <option value="secretary" <?= $member['group_role'] === 'secretary' ? 'selected' : '' ?>>Secretary</option>
                                                <option value="member" <?= $member['group_role'] === 'member' ? 'selected' : '' ?>>Member</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Status</label>
                                            <select class="form-select" name="status">
                                                <option value="active" <?= $member['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                                                <option value="invited" <?= $member['status'] === 'invited' ? 'selected' : '' ?>>Invited</option>
                                                <option value="inactive" <?= $member['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Registration fee required</label>
                                            <select class="form-select" name="registration_fee_required">
                                                <option value="0" <?= (int) ($member['registration_fee_required'] ?? 0) === 0 ? 'selected' : '' ?>>No</option>
                                                <option value="1" <?= (int) ($member['registration_fee_required'] ?? 0) === 1 ? 'selected' : '' ?>>Yes</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">Registration fee amount</label>
                                            <input class="form-control" type="number" step="0.01" min="0" name="registration_fee_amount" value="<?= e($member['registration_fee_amount'] ?? 0) ?>">
                                        </div>
                                        <div class="col-12 d-flex justify-content-end">
                                            <button class="btn btn-primary btn-sm" type="submit">Update member</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="app-modal" data-app-modal="member-statement-export" hidden>
    <div class="app-modal__backdrop" data-close-modal></div>
    <div class="app-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="memberStatementExportTitle">
        <div class="app-modal__header">
            <div>
                <h2 class="h5 fw-bold mb-1" id="memberStatementExportTitle">Download member statement</h2>
                <p class="small-muted mb-0">Choose a date range or switch to all time, then the statement will download as a verified PDF.</p>
            </div>
            <button class="app-modal__close" type="button" data-close-modal aria-label="Close">&times;</button>
        </div>
        <div class="app-modal__body">
            <div class="app-modal__summary app-modal__summary--stacked" data-member-statement-export-summary></div>
            <form class="row g-3 mt-1" data-member-statement-export-form>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" id="member_statement_all_time" type="checkbox" checked>
                        <label class="form-check-label" for="member_statement_all_time">Download all time statement</label>
                    </div>
                    <div class="small-muted mt-1">Leave this checked to include the member's full statement history. Uncheck it to export a selected period.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="member_statement_date_from">From</label>
                    <input class="form-control" id="member_statement_date_from" type="date">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="member_statement_date_to">To</label>
                    <input class="form-control" id="member_statement_date_to" type="date">
                </div>
                <div class="col-12 d-flex justify-content-end gap-2">
                    <button class="btn btn-outline-dark" type="button" data-close-modal>Cancel</button>
                    <button class="btn btn-primary" type="button" data-member-statement-export-submit>Download PDF</button>
                </div>
            </form>
        </div>
    </div>
</div>
