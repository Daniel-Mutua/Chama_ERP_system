USE chama;

CREATE TABLE IF NOT EXISTS chama_accounting_settings (
    chama_id BIGINT UNSIGNED PRIMARY KEY,
    opening_balance_date DATE NOT NULL,
    opening_balance DECIMAL(14,2) NOT NULL DEFAULT 0.00,
    opening_notes TEXT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_chama_accounting_settings_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_chama_accounting_settings_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_chama_accounting_settings_updated_by FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS loan_interest_rate_history (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    rate_percent DECIMAL(5,2) NOT NULL,
    effective_date DATE NOT NULL,
    notes VARCHAR(255) NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_loan_interest_rate_history_chama_effective (chama_id, effective_date),
    CONSTRAINT fk_loan_interest_rate_history_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_loan_interest_rate_history_created_by FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS member_monthly_dues (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    due_month DATE NOT NULL,
    due_amount DECIMAL(12,2) NOT NULL DEFAULT 140.00,
    covered_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    status ENUM('pending', 'partial', 'paid') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_member_monthly_dues_unique (chama_id, member_id, due_month),
    KEY idx_member_monthly_dues_status (chama_id, due_month, status),
    CONSTRAINT fk_member_monthly_dues_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_member_monthly_dues_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

ALTER TABLE contributions
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER amount;

ALTER TABLE contributions
    ADD COLUMN due_covered_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER transaction_cost;

ALTER TABLE contributions
    ADD COLUMN loan_applied_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER due_covered_amount;

ALTER TABLE contributions
    ADD COLUMN savings_applied_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER loan_applied_amount;

ALTER TABLE loans
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER amount_approved;

ALTER TABLE repayments
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER amount;

ALTER TABLE repayments
    ADD COLUMN ledger_posted TINYINT(1) NOT NULL DEFAULT 1 AFTER transaction_cost;

ALTER TABLE expenses
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER amount;

ALTER TABLE merry_go_round
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER payout_amount;

ALTER TABLE transactions
    ADD COLUMN transaction_cost DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER amount;

ALTER TABLE transactions
    ADD COLUMN net_amount DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER transaction_cost;

ALTER TABLE transactions
    ADD COLUMN balance_after DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER net_amount;

ALTER TABLE transactions
    ADD COLUMN cumulative_transaction_cost DECIMAL(14,2) NOT NULL DEFAULT 0.00 AFTER balance_after;

ALTER TABLE transactions
    ADD COLUMN reference_code VARCHAR(120) NULL AFTER description;
