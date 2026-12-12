USE chama;

ALTER TABLE members
    ADD COLUMN registration_fee_required TINYINT(1) NOT NULL DEFAULT 0 AFTER joined_at;

ALTER TABLE members
    ADD COLUMN registration_fee_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER registration_fee_required;

ALTER TABLE contributions
    ADD COLUMN registration_fee_applied_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00 AFTER due_covered_amount;
