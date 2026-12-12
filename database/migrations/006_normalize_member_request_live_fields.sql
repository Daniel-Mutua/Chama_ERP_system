USE chama;

UPDATE loans
SET principal_amount = 0.00,
    interest_rate = 0.00,
    total_payable = 0.00,
    amount_approved = NULL,
    transaction_cost = 0.00,
    due_date = NULL
WHERE source_type = 'member_request'
  AND status IN ('pending', 'rejected');
