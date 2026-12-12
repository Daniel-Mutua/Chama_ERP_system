USE chama;

CREATE TABLE IF NOT EXISTS document_verifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NULL,
    created_by_user_id BIGINT UNSIGNED NULL,
    report_type VARCHAR(50) NOT NULL,
    document_title VARCHAR(120) NOT NULL,
    verification_code CHAR(10) NOT NULL,
    verification_url VARCHAR(255) NOT NULL,
    scope_label VARCHAR(255) NULL,
    period_from DATE NULL,
    period_to DATE NULL,
    as_at_date DATE NULL,
    payload_json LONGTEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_document_verifications_code (verification_code),
    KEY idx_document_verifications_chama_created (chama_id, created_at),
    KEY idx_document_verifications_report_created (report_type, created_at),
    CONSTRAINT fk_document_verifications_chama
        FOREIGN KEY (chama_id) REFERENCES chamas(id)
        ON DELETE SET NULL,
    CONSTRAINT fk_document_verifications_user
        FOREIGN KEY (created_by_user_id) REFERENCES users(id)
        ON DELETE SET NULL
);
