USE chama;

CREATE TABLE IF NOT EXISTS historical_import_batches (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    source_filename VARCHAR(255) NOT NULL,
    source_hash VARCHAR(64) NOT NULL,
    source_year INT NOT NULL,
    summary_json LONGTEXT NULL,
    assumptions_json LONGTEXT NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_historical_import_batches_chama_created (chama_id, created_at),
    CONSTRAINT fk_historical_import_batches_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_historical_import_batches_created_by FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS historical_import_items (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    batch_id BIGINT UNSIGNED NOT NULL,
    source_key VARCHAR(255) NOT NULL,
    entry_type ENUM('member', 'contribution', 'loan') NOT NULL,
    member_name VARCHAR(200) NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    contribution_id BIGINT UNSIGNED NULL,
    loan_id BIGINT UNSIGNED NULL,
    row_date DATE NULL,
    amount DECIMAL(12,2) NULL,
    raw_paid_in DECIMAL(12,2) NULL,
    raw_paid_out DECIMAL(12,2) NULL,
    raw_interest DECIMAL(12,2) NULL,
    raw_payload LONGTEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_historical_import_items_source_key (source_key),
    KEY idx_historical_import_items_batch_entry (batch_id, entry_type),
    CONSTRAINT fk_historical_import_items_batch FOREIGN KEY (batch_id) REFERENCES historical_import_batches(id) ON DELETE CASCADE,
    CONSTRAINT fk_historical_import_items_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL,
    CONSTRAINT fk_historical_import_items_contribution FOREIGN KEY (contribution_id) REFERENCES contributions(id) ON DELETE SET NULL,
    CONSTRAINT fk_historical_import_items_loan FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE SET NULL
);
