USE chama;

ALTER TABLE notifications
    MODIFY COLUMN type ENUM(
        'contribution_reminder',
        'loan_due',
        'payment_confirmed',
        'approval_required',
        'approval_update',
        'mpesa_unmatched',
        'compliance',
        'general'
    ) NOT NULL;

ALTER TABLE notifications
    ADD COLUMN recipient_user_id BIGINT UNSIGNED NULL AFTER member_id;

ALTER TABLE notifications
    ADD COLUMN recipient_role ENUM('official', 'member', 'all') NULL AFTER recipient_user_id;

ALTER TABLE notifications
    ADD COLUMN action_url VARCHAR(255) NULL AFTER message;

ALTER TABLE notifications
    ADD COLUMN dedupe_key VARCHAR(160) NULL AFTER action_url;

ALTER TABLE notifications
    ADD COLUMN payload_json LONGTEXT NULL AFTER dedupe_key;

ALTER TABLE notifications
    ADD COLUMN read_at DATETIME NULL AFTER sent_at;

ALTER TABLE notifications
    ADD KEY idx_notifications_recipient (chama_id, member_id, recipient_user_id, read_at, created_at);

UPDATE notifications
SET recipient_role = CASE
    WHEN member_id IS NULL THEN 'official'
    ELSE 'member'
END
WHERE recipient_role IS NULL;

ALTER TABLE notifications
    ADD UNIQUE KEY uq_notifications_chama_dedupe (chama_id, dedupe_key);

ALTER TABLE notifications
    ADD CONSTRAINT fk_notifications_recipient_user FOREIGN KEY (recipient_user_id) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE expenses
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER amount;

ALTER TABLE expenses
    ADD COLUMN payment_method ENUM('cash', 'mpesa', 'bank', 'cheque') NOT NULL DEFAULT 'mpesa' AFTER description;

ALTER TABLE expenses
    ADD COLUMN reference_no VARCHAR(100) NULL AFTER payment_method;

ALTER TABLE expenses
    ADD COLUMN idempotency_key VARCHAR(120) NULL AFTER reference_no;

ALTER TABLE expenses
    ADD COLUMN approval_status ENUM('pending', 'posted', 'rejected') NOT NULL DEFAULT 'posted' AFTER idempotency_key;

ALTER TABLE expenses
    ADD COLUMN posted_at DATETIME NULL AFTER approval_status;

ALTER TABLE expenses
    ADD COLUMN approved_by BIGINT UNSIGNED NULL AFTER recorded_by;

ALTER TABLE expenses
    ADD COLUMN is_reversed TINYINT(1) NOT NULL DEFAULT 0 AFTER approved_by;

ALTER TABLE expenses
    ADD COLUMN reversed_at DATETIME NULL AFTER is_reversed;

ALTER TABLE expenses
    ADD COLUMN reversal_transaction_id BIGINT UNSIGNED NULL AFTER reversed_at;

ALTER TABLE expenses
    ADD COLUMN reversal_reason VARCHAR(255) NULL AFTER reversal_transaction_id;

ALTER TABLE expenses
    ADD UNIQUE KEY uq_expenses_chama_idempotency (chama_id, idempotency_key);

ALTER TABLE expenses
    ADD CONSTRAINT fk_expenses_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE expenses
    ADD CONSTRAINT fk_expenses_reversal_transaction FOREIGN KEY (reversal_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;

ALTER TABLE merry_go_round
    ADD COLUMN payment_method ENUM('cash', 'mpesa', 'bank', 'cheque') NULL AFTER status;

ALTER TABLE merry_go_round
    ADD COLUMN reference_no VARCHAR(100) NULL AFTER payment_method;

ALTER TABLE merry_go_round
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER reference_no;

ALTER TABLE merry_go_round
    ADD COLUMN notes TEXT NULL AFTER transaction_cost;

ALTER TABLE merry_go_round
    ADD COLUMN paid_by BIGINT UNSIGNED NULL AFTER notes;

ALTER TABLE merry_go_round
    ADD COLUMN idempotency_key VARCHAR(120) NULL AFTER paid_by;

ALTER TABLE merry_go_round
    ADD COLUMN reversal_transaction_id BIGINT UNSIGNED NULL AFTER idempotency_key;

ALTER TABLE merry_go_round
    ADD COLUMN reversal_reason VARCHAR(255) NULL AFTER reversal_transaction_id;

ALTER TABLE merry_go_round
    ADD UNIQUE KEY uq_merry_go_round_chama_idempotency (chama_id, idempotency_key);

ALTER TABLE merry_go_round
    ADD KEY idx_merry_go_round_chama_status_date (chama_id, status, scheduled_payout_date);

ALTER TABLE merry_go_round
    ADD CONSTRAINT fk_mgr_paid_by FOREIGN KEY (paid_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE merry_go_round
    ADD CONSTRAINT fk_mgr_reversal_transaction FOREIGN KEY (reversal_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;

ALTER TABLE daraja_transactions
    ADD COLUMN reconciliation_status ENUM('matched', 'unmatched', 'ignored') NOT NULL DEFAULT 'matched' AFTER status;

ALTER TABLE daraja_transactions
    ADD COLUMN reconciliation_note VARCHAR(255) NULL AFTER reconciliation_status;

ALTER TABLE daraja_transactions
    ADD COLUMN reconciled_by BIGINT UNSIGNED NULL AFTER reconciliation_note;

ALTER TABLE daraja_transactions
    ADD COLUMN reconciled_at DATETIME NULL AFTER reconciled_by;

ALTER TABLE daraja_transactions
    ADD KEY idx_daraja_reconciliation (chama_id, reconciliation_status, created_at);

ALTER TABLE daraja_transactions
    ADD CONSTRAINT fk_daraja_transactions_reconciled_by FOREIGN KEY (reconciled_by) REFERENCES users(id) ON DELETE SET NULL;

UPDATE daraja_transactions
SET reconciliation_status = CASE
    WHEN category = 'contribution' AND status = 'success' AND contribution_id IS NULL THEN 'unmatched'
    ELSE 'matched'
END
WHERE reconciliation_status = 'matched';

CREATE TABLE IF NOT EXISTS approval_policies (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    action_type VARCHAR(60) NOT NULL,
    is_enabled TINYINT(1) NOT NULL DEFAULT 0,
    required_approvals TINYINT UNSIGNED NOT NULL DEFAULT 1,
    threshold_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_approval_policies_action (chama_id, action_type),
    CONSTRAINT fk_approval_policies_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_approval_policies_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS approval_requests (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    action_type VARCHAR(60) NOT NULL,
    subject_type VARCHAR(80) NULL,
    subject_id BIGINT UNSIGNED NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    required_approvals TINYINT UNSIGNED NOT NULL DEFAULT 1,
    payload_json LONGTEXT NULL,
    status ENUM('pending', 'approved', 'executed', 'rejected', 'cancelled') NOT NULL DEFAULT 'pending',
    requested_by BIGINT UNSIGNED NOT NULL,
    executed_by BIGINT UNSIGNED NULL,
    executed_at DATETIME NULL,
    rejection_reason VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_approval_requests_chama_status (chama_id, status, created_at),
    KEY idx_approval_requests_subject (subject_type, subject_id),
    CONSTRAINT fk_approval_requests_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_approval_requests_requested_by FOREIGN KEY (requested_by) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_approval_requests_executed_by FOREIGN KEY (executed_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS approval_actions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    approval_request_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    decision ENUM('approve', 'reject') NOT NULL,
    comment VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_approval_actions_user (approval_request_id, user_id),
    KEY idx_approval_actions_request_decision (approval_request_id, decision),
    CONSTRAINT fk_approval_actions_request FOREIGN KEY (approval_request_id) REFERENCES approval_requests(id) ON DELETE CASCADE,
    CONSTRAINT fk_approval_actions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS chama_compliance_settings (
    chama_id BIGINT UNSIGNED PRIMARY KEY,
    privacy_notice TEXT NULL,
    privacy_version VARCHAR(40) NOT NULL DEFAULT 'v1',
    odpc_registration_status ENUM('not_started', 'in_progress', 'registered', 'exempt') NOT NULL DEFAULT 'not_started',
    odpc_registration_number VARCHAR(80) NULL,
    data_retention_months INT UNSIGNED NOT NULL DEFAULT 84,
    breach_contact_name VARCHAR(150) NULL,
    breach_contact_email VARCHAR(150) NULL,
    breach_contact_phone VARCHAR(30) NULL,
    member_consent_required TINYINT(1) NOT NULL DEFAULT 1,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_chama_compliance_settings_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_chama_compliance_settings_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

ALTER TABLE members
    ADD COLUMN privacy_consent_at DATETIME NULL AFTER invitation_expires_at;

ALTER TABLE members
    ADD COLUMN privacy_consent_version VARCHAR(40) NULL AFTER privacy_consent_at;
