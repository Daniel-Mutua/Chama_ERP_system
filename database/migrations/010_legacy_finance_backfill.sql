UPDATE contributions
SET savings_applied_amount = ROUND(
        amount
        - COALESCE(due_covered_amount, 0)
        - COALESCE(loan_applied_amount, 0),
        2
    )
WHERE is_reversed = 0
  AND COALESCE(savings_applied_amount, 0) = 0
  AND ROUND(
        amount
        - COALESCE(due_covered_amount, 0)
        - COALESCE(loan_applied_amount, 0),
        2
    ) >= 0
  AND ABS(
        ROUND(
            amount
            - (
                COALESCE(due_covered_amount, 0)
                + COALESCE(loan_applied_amount, 0)
                + COALESCE(savings_applied_amount, 0)
            ),
            2
        )
    ) > 0.009;

INSERT INTO transactions (
    transaction_uid,
    chama_id,
    member_id,
    source_type,
    source_id,
    entry_type,
    amount,
    transaction_cost,
    net_amount,
    opening_balance,
    closing_balance,
    balance_after,
    cumulative_transaction_cost,
    previous_transaction_hash,
    transaction_hash,
    reversal_of_transaction_id,
    is_reversal,
    description,
    reference_code,
    transaction_date,
    created_by
)
SELECT
    CONCAT('LEGACY-CONTRIBUTION-', c.id),
    c.chama_id,
    c.member_id,
    'contribution',
    c.id,
    'credit',
    c.amount,
    COALESCE(c.transaction_cost, 0),
    0,
    0,
    0,
    0,
    0,
    NULL,
    NULL,
    NULL,
    0,
    CONCAT('Backfilled contribution entry for ', COALESCE(m.full_name, 'member')),
    c.reference_no,
    CONCAT(c.contribution_date, ' 09:00:00'),
    COALESCE(c.recorded_by, m.user_id, 1)
FROM contributions c
LEFT JOIN members m ON m.id = c.member_id
LEFT JOIN transactions t
    ON t.source_type = 'contribution'
   AND t.source_id = c.id
WHERE c.is_reversed = 0
  AND t.id IS NULL;

INSERT INTO transactions (
    transaction_uid,
    chama_id,
    member_id,
    source_type,
    source_id,
    entry_type,
    amount,
    transaction_cost,
    net_amount,
    opening_balance,
    closing_balance,
    balance_after,
    cumulative_transaction_cost,
    previous_transaction_hash,
    transaction_hash,
    reversal_of_transaction_id,
    is_reversal,
    description,
    reference_code,
    transaction_date,
    created_by
)
SELECT
    CONCAT('LEGACY-REPAYMENT-', r.id),
    r.chama_id,
    r.member_id,
    'loan_repayment',
    r.id,
    'credit',
    r.amount,
    COALESCE(r.transaction_cost, 0),
    0,
    0,
    0,
    0,
    0,
    NULL,
    NULL,
    NULL,
    0,
    CONCAT('Backfilled loan repayment entry for ', COALESCE(m.full_name, 'member')),
    r.reference_no,
    CONCAT(r.payment_date, ' 13:00:00'),
    COALESCE(r.recorded_by, m.user_id, 1)
FROM repayments r
LEFT JOIN members m ON m.id = r.member_id
LEFT JOIN transactions t
    ON t.source_type = 'loan_repayment'
   AND t.source_id = r.id
WHERE r.is_reversed = 0
  AND r.ledger_posted = 1
  AND t.id IS NULL;

INSERT INTO transactions (
    transaction_uid,
    chama_id,
    member_id,
    source_type,
    source_id,
    entry_type,
    amount,
    transaction_cost,
    net_amount,
    opening_balance,
    closing_balance,
    balance_after,
    cumulative_transaction_cost,
    previous_transaction_hash,
    transaction_hash,
    reversal_of_transaction_id,
    is_reversal,
    description,
    reference_code,
    transaction_date,
    created_by
)
SELECT
    CONCAT('LEGACY-LOAN-', l.id),
    l.chama_id,
    l.member_id,
    'loan_disbursement',
    l.id,
    'debit',
    l.principal_amount,
    COALESCE(l.transaction_cost, 0),
    0,
    0,
    0,
    0,
    0,
    NULL,
    NULL,
    NULL,
    0,
    CONCAT('Backfilled loan disbursement entry for ', COALESCE(m.full_name, 'member')),
    l.reference_no,
    COALESCE(l.approved_at, l.applied_at, NOW()),
    COALESCE(l.approved_by, l.requested_by_user_id, m.user_id, 1)
FROM loans l
LEFT JOIN members m ON m.id = l.member_id
LEFT JOIN transactions t
    ON t.source_type = 'loan_disbursement'
   AND t.source_id = l.id
WHERE l.status IN ('approved', 'disbursed', 'closed')
  AND l.is_opening_balance = 0
  AND t.id IS NULL;
