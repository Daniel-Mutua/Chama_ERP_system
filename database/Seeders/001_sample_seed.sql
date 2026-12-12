USE chama;

INSERT INTO users (id, first_name, last_name, email, phone, password_hash, status, email_verified_at, last_login_at) VALUES
(1, 'Grace', 'Wanjiru', 'admin@chama.test', '0712345678', '$2y$10$5mlxIWGVw.jR9jGUtF2lEuM9zzVFkGA6m0wPwJwkBxKFPhMOz5p2i', 'active', NOW(), NOW()),
(2, 'Peter', 'Mwangi', 'treasurer@chama.test', '0722000001', '$2y$10$Mfa57W3w60J11dqpqrVIF.qDtJMaaj9I/BM95qQc.A6uKrd01xwQi', 'active', NOW(), NOW()),
(3, 'Faith', 'Akinyi', 'member@chama.test', '0722000002', '$2y$10$o4LegpFz1kNOx/Dhr0Ii1.tERSk9PNhy5yI0eW4HPhfqC3ayd.sU.', 'active', NOW(), NOW())
ON DUPLICATE KEY UPDATE email = VALUES(email);

INSERT INTO chamas (id, name, description, registration_number, contribution_schedule, default_contribution_amount, loan_interest_rate, merry_go_round_enabled, start_date, created_by) VALUES
(1, 'Ufanisi Women Chama', 'A savings and investment group for monthly savings, soft loans, and merry-go-round payouts.', 'CHM-KE-001', 'monthly', 5000.00, 12.50, 1, '2026-01-01', 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO chama_accounting_settings (chama_id, opening_balance_date, opening_balance, opening_notes, policy_cutover_date, equity_brought_forward, created_by, updated_by) VALUES
(1, '2026-02-28', 15000.00, 'Seeded opening balance to support the sample March ledger flows.', '2026-04-10', 15000.00, 1, 1)
ON DUPLICATE KEY UPDATE opening_balance = VALUES(opening_balance), opening_balance_date = VALUES(opening_balance_date);

INSERT INTO members (id, chama_id, user_id, full_name, email, phone, national_id, access_role, group_role, status, joined_at, invited_by) VALUES
(1, 1, 1, 'Grace Wanjiru', 'admin@chama.test', '0712345678', '29876543', 'admin', 'chairperson', 'active', '2026-01-01', 1),
(2, 1, 2, 'Peter Mwangi', 'treasurer@chama.test', '0722000001', '31004567', 'treasurer', 'treasurer', 'active', '2026-01-05', 1),
(3, 1, 3, 'Faith Akinyi', 'member@chama.test', '0722000002', '32225678', 'member', 'member', 'active', '2026-01-08', 1)
ON DUPLICATE KEY UPDATE full_name = VALUES(full_name);

INSERT INTO contributions (id, chama_id, member_id, amount, transaction_cost, due_covered_amount, loan_applied_amount, savings_applied_amount, contribution_date, schedule_type, period_start, period_end, payment_method, reference_no, notes, recorded_by) VALUES
(1, 1, 1, 5000.00, 0.00, 0.00, 0.00, 5000.00, '2026-03-01', 'monthly', '2026-03-01', '2026-03-31', 'mpesa', 'MPESA-1001', 'March contribution', 2),
(2, 1, 2, 5000.00, 0.00, 0.00, 0.00, 5000.00, '2026-03-02', 'monthly', '2026-03-01', '2026-03-31', 'bank', 'BANK-1002', 'March contribution', 2),
(3, 1, 3, 5000.00, 0.00, 0.00, 0.00, 5000.00, '2026-03-03', 'monthly', '2026-03-01', '2026-03-31', 'cash', 'CASH-1003', 'March contribution', 2)
ON DUPLICATE KEY UPDATE amount = VALUES(amount);

INSERT INTO loans (id, chama_id, member_id, source_type, principal_amount, interest_rate, total_payable, amount_approved, transaction_cost, payment_method, reference_no, status, due_date, applied_at, approved_at, approved_by, notes) VALUES
(1, 1, 3, 'admin_direct', 15000.00, 12.50, 16875.00, 15000.00, 0.00, 'mpesa', 'LOAN-1001', 'approved', '2026-06-30', NOW(), NOW(), 1, 'School fees support')
ON DUPLICATE KEY UPDATE status = VALUES(status);

INSERT INTO repayments (id, loan_id, chama_id, member_id, amount, payment_date, payment_method, reference_no, notes, recorded_by) VALUES
(1, 1, 1, 3, 3000.00, '2026-03-25', 'mpesa', 'MPESA-R-001', 'First installment', 2)
ON DUPLICATE KEY UPDATE amount = VALUES(amount);

INSERT INTO expenses (id, chama_id, expense_date, category, amount, description, recorded_by) VALUES
(1, 1, '2026-03-15', 'Stationery', 1200.00, 'Receipt book and meeting stationery', 1)
ON DUPLICATE KEY UPDATE amount = VALUES(amount);

INSERT INTO merry_go_round (id, chama_id, member_id, cycle_name, payout_order, payout_amount, scheduled_payout_date, actual_payout_date, status) VALUES
(1, 1, 1, 'Q1 2026 Rotation', 1, 15000.00, '2026-03-31', '2026-03-31', 'paid'),
(2, 1, 2, 'Q1 2026 Rotation', 2, 15000.00, '2026-04-30', NULL, 'pending'),
(3, 1, 3, 'Q1 2026 Rotation', 3, 15000.00, '2026-05-31', NULL, 'pending')
ON DUPLICATE KEY UPDATE status = VALUES(status);

INSERT INTO transactions (id, chama_id, member_id, source_type, source_id, entry_type, amount, description, transaction_date, created_by) VALUES
(1, 1, 1, 'contribution', 1, 'credit', 5000.00, 'Monthly contribution by Grace Wanjiru', '2026-03-01 10:00:00', 2),
(2, 1, 2, 'contribution', 2, 'credit', 5000.00, 'Monthly contribution by Peter Mwangi', '2026-03-02 10:00:00', 2),
(3, 1, 3, 'contribution', 3, 'credit', 5000.00, 'Monthly contribution by Faith Akinyi', '2026-03-03 10:00:00', 2),
(7, 1, 3, 'loan_disbursement', 1, 'debit', 15000.00, 'Loan disbursement to Faith Akinyi', '2026-03-10 11:00:00', 1),
(4, 1, 3, 'loan_repayment', 1, 'credit', 3000.00, 'Loan repayment by Faith Akinyi', '2026-03-25 14:15:00', 2),
(5, 1, NULL, 'expense', 1, 'debit', 1200.00, 'Stationery expense', '2026-03-15 09:30:00', 1),
(6, 1, 1, 'merry_go_round_payout', 1, 'debit', 15000.00, 'Merry-go-round payout to Grace Wanjiru', '2026-03-31 17:00:00', 1)
ON DUPLICATE KEY UPDATE amount = VALUES(amount);

INSERT INTO notifications (id, chama_id, member_id, type, channel, title, message, scheduled_for, sent_at, status) VALUES
(1, 1, 3, 'loan_due', 'in_app', 'Loan installment due', 'Your next loan repayment is due in 7 days.', DATE_ADD(NOW(), INTERVAL 1 DAY), NULL, 'pending'),
(2, 1, NULL, 'contribution_reminder', 'in_app', 'Monthly contribution reminder', 'Monthly chama contributions are due by the 5th of each month.', DATE_ADD(NOW(), INTERVAL 2 DAY), NULL, 'pending')
ON DUPLICATE KEY UPDATE status = VALUES(status);
