CREATE DATABASE IF NOT EXISTS chama CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE chama;

CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(30) NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    status ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    last_login_at DATETIME NULL,
    email_verified_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS chamas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    registration_number VARCHAR(100) NULL,
    contribution_schedule ENUM('weekly', 'monthly') NOT NULL DEFAULT 'monthly',
    default_contribution_amount DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    loan_interest_rate DECIMAL(5,2) NOT NULL DEFAULT 10.00,
    merry_go_round_enabled TINYINT(1) NOT NULL DEFAULT 1,
    start_date DATE NULL,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_chamas_created_by FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS members (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NULL,
    full_name VARCHAR(200) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NULL,
    national_id VARCHAR(30) NULL,
    access_role ENUM('admin', 'treasurer', 'member') NOT NULL DEFAULT 'member',
    group_role ENUM('chairperson', 'treasurer', 'secretary', 'member') NOT NULL DEFAULT 'member',
    status ENUM('invited', 'active', 'inactive') NOT NULL DEFAULT 'active',
    joined_at DATE NULL,
    invited_by BIGINT UNSIGNED NULL,
    invitation_token VARCHAR(120) NULL,
    invitation_expires_at DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_members_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_members_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_members_invited_by FOREIGN KEY (invited_by) REFERENCES users(id) ON DELETE SET NULL,
    UNIQUE KEY uq_members_chama_email (chama_id, email),
    UNIQUE KEY uq_members_chama_phone (chama_id, phone)
);

CREATE TABLE IF NOT EXISTS contributions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    contribution_date DATE NOT NULL,
    schedule_type ENUM('weekly', 'monthly', 'adhoc') NOT NULL DEFAULT 'monthly',
    period_start DATE NULL,
    period_end DATE NULL,
    payment_method ENUM('cash', 'mpesa', 'bank', 'cheque') NOT NULL DEFAULT 'mpesa',
    reference_no VARCHAR(100) NULL,
    notes TEXT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_contributions_chama_date (chama_id, contribution_date),
    CONSTRAINT fk_contributions_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_contributions_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    CONSTRAINT fk_contributions_recorded_by FOREIGN KEY (recorded_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS loans (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    principal_amount DECIMAL(12,2) NOT NULL,
    interest_rate DECIMAL(5,2) NOT NULL,
    total_payable DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    amount_approved DECIMAL(12,2) NULL,
    status ENUM('pending', 'approved', 'rejected', 'disbursed', 'closed') NOT NULL DEFAULT 'pending',
    due_date DATE NULL,
    applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    approved_at DATETIME NULL,
    approved_by BIGINT UNSIGNED NULL,
    notes TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    KEY idx_loans_chama_status (chama_id, status),
    CONSTRAINT fk_loans_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_loans_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    CONSTRAINT fk_loans_approved_by FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS repayments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    loan_id BIGINT UNSIGNED NOT NULL,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    payment_date DATE NOT NULL,
    payment_method ENUM('cash', 'mpesa', 'bank', 'cheque') NOT NULL DEFAULT 'mpesa',
    reference_no VARCHAR(100) NULL,
    notes TEXT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_repayments_loan FOREIGN KEY (loan_id) REFERENCES loans(id) ON DELETE CASCADE,
    CONSTRAINT fk_repayments_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_repayments_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE,
    CONSTRAINT fk_repayments_recorded_by FOREIGN KEY (recorded_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS expenses (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    expense_date DATE NOT NULL,
    category VARCHAR(120) NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description TEXT NOT NULL,
    recorded_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_expenses_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_expenses_recorded_by FOREIGN KEY (recorded_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS merry_go_round (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NOT NULL,
    cycle_name VARCHAR(150) NOT NULL,
    payout_order INT NOT NULL,
    payout_amount DECIMAL(12,2) NOT NULL,
    scheduled_payout_date DATE NOT NULL,
    actual_payout_date DATE NULL,
    status ENUM('pending', 'paid', 'skipped') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_mgr_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_mgr_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS transactions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    source_type ENUM('contribution', 'loan_disbursement', 'loan_repayment', 'expense', 'merry_go_round_payout', 'adjustment') NOT NULL,
    source_id BIGINT UNSIGNED NULL,
    entry_type ENUM('credit', 'debit') NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    description VARCHAR(255) NOT NULL,
    transaction_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_by BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_transactions_chama_date (chama_id, transaction_date),
    CONSTRAINT fk_transactions_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_transactions_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL,
    CONSTRAINT fk_transactions_created_by FOREIGN KEY (created_by) REFERENCES users(id)
);

CREATE TABLE IF NOT EXISTS notifications (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    chama_id BIGINT UNSIGNED NOT NULL,
    member_id BIGINT UNSIGNED NULL,
    type ENUM('contribution_reminder', 'loan_due', 'general') NOT NULL,
    channel ENUM('in_app', 'email', 'sms') NOT NULL DEFAULT 'in_app',
    title VARCHAR(150) NOT NULL,
    message TEXT NOT NULL,
    scheduled_for DATETIME NULL,
    sent_at DATETIME NULL,
    status ENUM('pending', 'sent', 'failed') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notifications_chama FOREIGN KEY (chama_id) REFERENCES chamas(id) ON DELETE CASCADE,
    CONSTRAINT fk_notifications_member FOREIGN KEY (member_id) REFERENCES members(id) ON DELETE SET NULL
);
