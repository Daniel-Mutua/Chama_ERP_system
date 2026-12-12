USE chama;

ALTER TABLE chama_accounting_settings
    ADD COLUMN policy_cutover_date DATE NULL DEFAULT '2026-04-10' AFTER opening_notes;

ALTER TABLE chama_accounting_settings
    ADD COLUMN equity_brought_forward DECIMAL(14,2) NULL AFTER policy_cutover_date;

INSERT INTO chama_accounting_settings (
    chama_id,
    opening_balance_date,
    opening_balance,
    opening_notes,
    policy_cutover_date,
    equity_brought_forward,
    created_by,
    updated_by
)
SELECT c.id,
       COALESCE(
           (SELECT DATE(MIN(t.transaction_date)) FROM transactions t WHERE t.chama_id = c.id),
           (SELECT MIN(ct.contribution_date) FROM contributions ct WHERE ct.chama_id = c.id),
           (SELECT DATE(MIN(l.applied_at)) FROM loans l WHERE l.chama_id = c.id),
           c.start_date,
           '2026-04-10'
       ) AS opening_balance_date,
       0.00 AS opening_balance,
       'Auto-created accounting settings during balance-sheet hardening backfill.' AS opening_notes,
       '2026-04-10' AS policy_cutover_date,
       NULL AS equity_brought_forward,
       c.created_by,
       c.created_by
FROM chamas c
LEFT JOIN chama_accounting_settings s ON s.chama_id = c.id
WHERE s.chama_id IS NULL;

UPDATE chama_accounting_settings
SET policy_cutover_date = '2026-04-10'
WHERE policy_cutover_date IS NULL;

UPDATE chama_accounting_settings s
SET s.equity_brought_forward = ROUND(
    COALESCE(s.opening_balance, 0)
    + COALESCE(
        (
            SELECT SUM(
                (CASE WHEN t.entry_type = 'credit' THEN t.amount ELSE -t.amount END) - COALESCE(t.transaction_cost, 0)
            )
            FROM transactions t
            WHERE t.chama_id = s.chama_id
              AND t.transaction_date < CONCAT(s.policy_cutover_date, ' 00:00:00')
        ),
        0
    )
    + COALESCE(
        (
            SELECT SUM(
                GREATEST(
                    l.principal_amount - COALESCE(
                        (
                            SELECT SUM(r.amount)
                            FROM repayments r
                            WHERE r.loan_id = l.id
                              AND r.payment_date < s.policy_cutover_date
                        ),
                        0
                    ),
                    0
                )
            )
            FROM loans l
            WHERE l.chama_id = s.chama_id
              AND l.applied_at < CONCAT(s.policy_cutover_date, ' 00:00:00')
              AND l.status IN ('approved', 'disbursed', 'closed')
        ),
        0
    )
    - COALESCE(
        (
            SELECT SUM(c.savings_applied_amount)
            FROM contributions c
            WHERE c.chama_id = s.chama_id
              AND c.contribution_date < s.policy_cutover_date
        ),
        0
    ),
    2
)
WHERE s.equity_brought_forward IS NULL;

ALTER TABLE loans
    ADD COLUMN is_opening_balance TINYINT(1) NOT NULL DEFAULT 0 AFTER reference_no;

ALTER TABLE loans
    ADD KEY idx_loans_chama_opening (chama_id, is_opening_balance);

UPDATE loans
SET is_opening_balance = 1
WHERE is_opening_balance = 0
  AND notes LIKE '%Opening loan balance carried forward%';
