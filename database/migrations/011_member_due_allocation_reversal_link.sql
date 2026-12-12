USE chama;

ALTER TABLE member_due_allocations
    ADD COLUMN reversal_transaction_id BIGINT UNSIGNED NULL AFTER reversed_by;

ALTER TABLE member_due_allocations
    ADD CONSTRAINT fk_member_due_allocations_reversal_transaction
    FOREIGN KEY (reversal_transaction_id) REFERENCES transactions(id) ON DELETE SET NULL;
