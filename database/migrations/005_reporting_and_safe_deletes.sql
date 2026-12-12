USE chama;

CREATE TABLE IF NOT EXISTS member_due_allocations (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    due_id BIGINT UNSIGNED NOT NULL,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    contribution_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    allocated_on DATE NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_member_due_allocations_due (due_id),
    KEY idx_member_due_allocations_contribution (contribution_id),
    KEY idx_member_due_allocations_member_date (member_id, allocated_on),
    CONSTRAINT fk_member_due_allocations_due FOREIGN KEY (due_id) REFERENCES member_monthly_dues(id) ON DELETE CASCADE,
    CONSTRAINT fk_member_due_allocations_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_member_due_allocations_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    CONSTRAINT fk_member_due_allocations_contribution FOREIGN KEY (contribution_id) REFERENCES contributions(id) ON DELETE CASCADE
);

ALTER TABLE repayments
    ADD COLUMN source_type VARCHAR(50) NULL AFTER ledger_posted;

ALTER TABLE repayments
    ADD COLUMN source_id BIGINT UNSIGNED NULL AFTER source_type;

ALTER TABLE repayments
    ADD KEY idx_repayments_source (source_type, source_id);

CREATE TABLE IF NOT EXISTS transaction_deletion_logs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    transaction_id BIGINT UNSIGNED NOT NULL,
    source_type VARCHAR(50) NOT NULL,
    source_id BIGINT UNSIGNED NULL,
    deleted_by BIGINT UNSIGNED NOT NULL,
    deletion_reason VARCHAR(255) NULL,
    snapshot JSON NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_transaction_deletion_logs_chama (chama_id, created_at),
    CONSTRAINT fk_transaction_deletion_logs_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_transaction_deletion_logs_deleted_by FOREIGN KEY (deleted_by) REFERENCES users(id) ON DELETE CASCADE
);
