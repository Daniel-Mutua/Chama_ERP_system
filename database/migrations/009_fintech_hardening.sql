USE chama;

CREATE TABLE IF NOT EXISTS chama_ledger_states (
    chama_id BIGINT UNSIGNED PRIMARY KEY,
    current_transaction_id BIGINT UNSIGNED NULL,
    current_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    cumulative_transaction_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    last_transaction_hash CHAR(64) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_chama_ledger_states_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS idempotency_keys (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    operation_type VARCHAR(100) NOT NULL,
    idempotency_key VARCHAR(120) NOT NULL,
    request_fingerprint CHAR(64) NOT NULL,
    status ENUM('processing', 'completed') NOT NULL DEFAULT 'processing',
    resource_type VARCHAR(80) NULL,
    resource_id BIGINT UNSIGNED NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_idempotency_keys_scope (chama_id, operation_type, idempotency_key),
    KEY idx_idempotency_keys_resource (resource_type, resource_id),
    CONSTRAINT fk_idempotency_keys_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_idempotency_keys_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS activity_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NULL,
    user_id BIGINT UNSIGNED NULL,
    member_id BIGINT UNSIGNED NULL,
    category VARCHAR(60) NOT NULL,
    action VARCHAR(80) NOT NULL,
    severity ENUM('info', 'warning', 'error') NOT NULL DEFAULT 'info',
    subject_type VARCHAR(80) NULL,
    subject_id BIGINT UNSIGNED NULL,
    request_id VARCHAR(64) NULL,
    ip_address VARCHAR(64) NULL,
    message VARCHAR(255) NOT NULL,
    context_json LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_activity_logs_chama_created (chama_id, created_at),
    KEY idx_activity_logs_category_created (category, created_at),
    CONSTRAINT fk_activity_logs_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE SET NULL,
    CONSTRAINT fk_activity_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_activity_logs_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS password_reset_tokens (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    issued_by BIGINT UNSIGNED NOT NULL,
    token_selector VARCHAR(32) NOT NULL,
    token_hash CHAR(64) NOT NULL,
    purpose ENUM('password_reset', 'portal_setup') NOT NULL DEFAULT 'password_reset',
    expires_at DATETIME NOT NULL,
    used_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_password_reset_tokens_selector (token_selector),
    KEY idx_password_reset_tokens_user (user_id, purpose, used_at, expires_at),
    CONSTRAINT fk_password_reset_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_password_reset_tokens_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL,
    CONSTRAINT fk_password_reset_tokens_issued_by FOREIGN KEY (issued_by) REFERENCES users(id) ON DELETE CASCADE
);

ALTER TABLE transactions
    MODIFY COLUMN source_type ENUM('contribution', 'loan_disbursement', 'loan_repayment', 'expense', 'merry_go_round_payout', 'adjustment', 'reversal') NOT NULL;

ALTER TABLE transactions
    ADD COLUMN transaction_uid VARCHAR(80) NULL AFTER id;

ALTER TABLE transactions
    ADD COLUMN opening_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER net_amount;

ALTER TABLE transactions
    ADD COLUMN closing_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER opening_balance;

ALTER TABLE transactions
    ADD COLUMN previous_transaction_hash CHAR(64) NULL AFTER closing_balance;

ALTER TABLE transactions
    ADD COLUMN transaction_hash CHAR(64) NULL AFTER previous_transaction_hash;

ALTER TABLE transactions
    ADD COLUMN reversal_of_transaction_id BIGINT UNSIGNED NULL AFTER transaction_hash;

ALTER TABLE transactions
    ADD COLUMN is_reversal TINYINT(1) NOT NULL DEFAULT 0 AFTER reversal_of_transaction_id;

UPDATE transactions
SET transaction_uid = CONCAT('LEGACY-TXN-', id)
WHERE transaction_uid IS NULL OR transaction_uid = '';

UPDATE transactions
SET opening_balance = ROUND(COALESCE(balance_after, 0) - COALESCE(net_amount, 0), 2),
    closing_balance = COALESCE(balance_after, 0)
WHERE opening_balance = 0
  AND closing_balance = 0;

ALTER TABLE transactions
    ADD UNIQUE KEY uq_transactions_transaction_uid (transaction_uid);

ALTER TABLE transactions
    ADD UNIQUE KEY uq_transactions_source_record (source_type, source_id);

ALTER TABLE transactions
    ADD CONSTRAINT fk_transactions_reversal_of FOREIGN KEY (reversal_of_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;

ALTER TABLE contributions
    ADD COLUMN idempotency_key VARCHAR(120) NULL AFTER reference_no;

ALTER TABLE contributions
    ADD COLUMN is_reversed TINYINT(1) NOT NULL DEFAULT 0 AFTER idempotency_key;

ALTER TABLE contributions
    ADD COLUMN reversed_at DATETIME NULL AFTER is_reversed;

ALTER TABLE contributions
    ADD COLUMN reversed_by BIGINT UNSIGNED NULL AFTER reversed_at;

ALTER TABLE contributions
    ADD COLUMN reversal_reason VARCHAR(255) NULL AFTER reversed_by;

ALTER TABLE contributions
    ADD COLUMN reversal_transaction_id BIGINT UNSIGNED NULL AFTER reversal_reason;

ALTER TABLE contributions
    ADD UNIQUE KEY uq_contributions_chama_idempotency (chama_id, idempotency_key);

ALTER TABLE contributions
    ADD CONSTRAINT fk_contributions_reversed_by FOREIGN KEY (reversed_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE contributions
    ADD CONSTRAINT fk_contributions_reversal_transaction FOREIGN KEY (reversal_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;

ALTER TABLE repayments
    ADD COLUMN idempotency_key VARCHAR(120) NULL AFTER reference_no;

ALTER TABLE repayments
    ADD COLUMN is_reversed TINYINT(1) NOT NULL DEFAULT 0 AFTER idempotency_key;

ALTER TABLE repayments
    ADD COLUMN reversed_at DATETIME NULL AFTER is_reversed;

ALTER TABLE repayments
    ADD COLUMN reversed_by BIGINT UNSIGNED NULL AFTER reversed_at;

ALTER TABLE repayments
    ADD COLUMN reversal_reason VARCHAR(255) NULL AFTER reversed_by;

ALTER TABLE repayments
    ADD COLUMN reversal_transaction_id BIGINT UNSIGNED NULL AFTER reversal_reason;

ALTER TABLE repayments
    ADD UNIQUE KEY uq_repayments_chama_idempotency (chama_id, idempotency_key);

ALTER TABLE repayments
    ADD CONSTRAINT fk_repayments_reversed_by FOREIGN KEY (reversed_by) REFERENCES users(id) ON DELETE SET NULL;

ALTER TABLE repayments
    ADD CONSTRAINT fk_repayments_reversal_transaction FOREIGN KEY (reversal_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;

ALTER TABLE loans
    MODIFY COLUMN status ENUM('pending', 'approved', 'rejected', 'disbursed', 'closed', 'reversed') NOT NULL DEFAULT 'pending';

ALTER TABLE loans
    ADD COLUMN request_idempotency_key VARCHAR(120) NULL AFTER request_note;

ALTER TABLE loans
    ADD COLUMN disbursement_idempotency_key VARCHAR(120) NULL AFTER reference_no;

ALTER TABLE loans
    ADD COLUMN reversal_transaction_id BIGINT UNSIGNED NULL AFTER disbursement_idempotency_key;

ALTER TABLE loans
    ADD COLUMN reversal_reason VARCHAR(255) NULL AFTER reversal_transaction_id;

ALTER TABLE loans
    ADD UNIQUE KEY uq_loans_chama_request_idempotency (chama_id, request_idempotency_key);

ALTER TABLE loans
    ADD UNIQUE KEY uq_loans_chama_disbursement_idempotency (chama_id, disbursement_idempotency_key);

ALTER TABLE loans
    ADD CONSTRAINT fk_loans_reversal_transaction FOREIGN KEY (reversal_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;

ALTER TABLE member_due_allocations
    ADD COLUMN is_reversed TINYINT(1) NOT NULL DEFAULT 0 AFTER amount;

ALTER TABLE member_due_allocations
    ADD COLUMN reversed_at DATETIME NULL AFTER is_reversed;

ALTER TABLE member_due_allocations
    ADD COLUMN reversed_by BIGINT UNSIGNED NULL AFTER reversed_at;

ALTER TABLE member_due_allocations
    ADD COLUMN reversal_reason VARCHAR(255) NULL AFTER reversed_by;

ALTER TABLE member_due_allocations
    ADD CONSTRAINT fk_member_due_allocations_reversed_by FOREIGN KEY (reversed_by) REFERENCES users(id) ON DELETE SET NULL;

INSERT INTO chama_ledger_states (chama_id, current_balance, cumulative_transaction_cost, last_transaction_hash)
SELECT c.id,
       COALESCE((
           SELECT t.balance_after
           FROM transactions t
           WHERE t.chama_id = c.id
           ORDER BY t.transaction_date DESC, t.id DESC
           LIMIT 1
       ), COALESCE(s.opening_balance, 0)),
       COALESCE((
           SELECT t.cumulative_transaction_cost
           FROM transactions t
           WHERE t.chama_id = c.id
           ORDER BY t.transaction_date DESC, t.id DESC
           LIMIT 1
       ), 0),
       NULL
FROM chamas c
LEFT JOIN chama_accounting_settings s ON s.chama_id = c.id
LEFT JOIN chama_ledger_states ls ON ls.chama_id = c.id
WHERE ls.chama_id IS NULL;
