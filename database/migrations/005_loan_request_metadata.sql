ALTER TABLE loans
    ADD COLUMN source_type ENUM('admin_direct', 'member_request') NOT NULL DEFAULT 'admin_direct' AFTER member_id;

ALTER TABLE loans
    ADD COLUMN requested_amount DECIMAL(12,2) NULL AFTER source_type;

ALTER TABLE loans
    ADD COLUMN requested_due_date DATE NULL AFTER requested_amount;

ALTER TABLE loans
    ADD COLUMN request_note TEXT NULL AFTER requested_due_date;

ALTER TABLE loans
    ADD COLUMN decision_note TEXT NULL AFTER request_note;

ALTER TABLE loans
    ADD COLUMN requested_by_user_id BIGINT UNSIGNED NULL AFTER decision_note;

ALTER TABLE loans
    ADD KEY idx_loans_source_status (chama_id, source_type, status);

ALTER TABLE loans
    ADD CONSTRAINT fk_loans_requested_by FOREIGN KEY (requested_by_user_id) REFERENCES users(id) ON DELETE SET NULL;

UPDATE loans
SET source_type = 'member_request'
WHERE status IN ('pending', 'rejected')
   OR notes LIKE '%Member portal loan request%';

UPDATE loans
SET requested_amount = principal_amount
WHERE source_type = 'member_request'
  AND requested_amount IS NULL;

UPDATE loans
SET requested_due_date = due_date
WHERE source_type = 'member_request'
  AND requested_due_date IS NULL;

UPDATE loans
SET request_note = NULLIF(
        TRIM(
            REPLACE(
                REPLACE(
                    REPLACE(COALESCE(notes, ''), ' | Member portal loan request', ''),
                    'Member portal loan request | ',
                    ''
                ),
                'Member portal loan request',
                ''
            )
        ),
        ''
    )
WHERE source_type = 'member_request'
  AND request_note IS NULL;

UPDATE loans
SET decision_note = NULLIF(
        TRIM(
            SUBSTRING_INDEX(COALESCE(notes, ''), 'Rejected:', -1)
        ),
        ''
    )
WHERE source_type = 'member_request'
  AND status = 'rejected'
  AND notes LIKE '%Rejected:%'
  AND decision_note IS NULL;
