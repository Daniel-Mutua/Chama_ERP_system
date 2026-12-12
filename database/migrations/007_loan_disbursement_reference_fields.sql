USE chama;

ALTER TABLE loans
    ADD COLUMN payment_method ENUM('cash', 'mpesa', 'bank', 'cheque') NULL AFTER transaction_cost;

ALTER TABLE loans
    ADD COLUMN reference_no VARCHAR(120) NULL AFTER payment_method;

UPDATE loans l
LEFT JOIN transactions t
    ON t.source_type = 'loan_disbursement'
   AND t.source_id = l.id
SET l.reference_no = t.reference_code
WHERE l.reference_no IS NULL
  AND t.reference_code IS NOT NULL;
