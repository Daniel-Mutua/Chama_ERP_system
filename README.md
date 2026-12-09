[chama_system_readme.md](https://github.com/user-attachments/files/36100419/chama_system_readme.md)
# Chama Management System

A comprehensive, fintech-hardened financial and administrative management platform built for **Chamas** (investment groups, SACCOs, and rotating savings associations). Built on a custom lightweight MVC architecture in PHP and MySQL, the system handles everything from M-Pesa Daraja payment automation and double-entry ledger accounting to loan lifecycle tracking, Merry-Go-Round cycles, and automated disaster recovery.

---

## Key Features

### Financial & Fintech Core
* **M-Pesa Daraja API Integration:** Built-in support for STK Push, C2B/B2C workflows, webhook/callback logging, and automated payment reconciliation.
* **Fintech Hardening & Ledger Integrity:** Idempotency key enforcement, strict transaction reversal workflows, safe transaction deletion logs, and automated ledger integrity verification.
* **Accounting & Reporting:** Double-entry ledger tracking, real-time Cashbook, Balance Sheet generation, Expense management, and legacy Excel workbook historical ledger imports.
* **Document Verification:** Built-in QR code generation and public verification endpoints for financial statements and official group receipts.

### Group & Member Operations
* **Contributions & Monthly Dues:** Automated monthly due billing, registration fee tracking, and smart payment allocation across member obligations.
* **Loan Management:** Full loan request workflows, interest rate history tracking, approval policies, disbursement reference logging, and repayment schedules.
* **Merry-Go-Round (ROSCA):** Automated cycle management and payout tracking for rotating savings groups.
* **Member Self-Service Portal:** Dedicated portal for members to view statements, track contributions, apply for loans, and initiate direct M-Pesa payments.

### Governance, Security & DevOps
* **Maker-Checker Approvals:** Configurable approval policies and multi-step approval queues for sensitive financial actions.
* **Audit & Compliance:** Comprehensive activity logs, compliance settings, CSRF protection, custom security headers, and role-based access control.
* **Automated Backups & Owner Console:** Scheduled SQL and JSON database snapshots, Google Drive backup scripts, and a dedicated Windows desktop **Owner Backup Console** (C# / WebView2).
* **Containerized Deployment:** Ready-to-use `Dockerfile` and `compose.yaml` configurations alongside local XAMPP/Apache tunneling scripts.

---

## Tech Stack

* **Backend:** PHP 8+ (Custom MVC Core, RESTful API & Web Router)
* **Database:** MySQL / MariaDB (15+ sequential schema migrations)
* **Frontend:** Vanilla JavaScript, Custom CSS, HTML5, `jsPDF` & `html2canvas` (client-side PDF statement exports), `QRCode.js`
* **Integrations:** Safaricom M-Pesa Daraja API
* **Infrastructure & Tooling:** Docker, Apache, PowerShell automation scripts, Python (documentation builder), C# / WinForms / WebView2 (Owner Console)

---

## Project Structure

```text
├── app/
│   ├── Controllers/       # Web & API controllers (Loans, Daraja, Ledger, MemberPortal, etc.)
│   ├── Core/              # Custom framework core (Router, Auth, Database, Csrf, Idempotency)
│   ├── Models/            # Data models & database entities
│   └── Services/          # Business logic (Accounting, DarajaService, LedgerIntegrity, Reports)
├── bootstrap/             # Application initialization
├── config/                # App, database, backup, and Daraja configurations
├── database/
│   ├── migrations/        # Sequential SQL schema migrations (001 through 015)
│   └── seeders/           # Initial sample data seeders
├── docker/                # Apache vhost, PHP production config, and container entrypoint
├── owner-console/         # Windows C# WebView2 desktop utility for backup management
├── public/                # Public web root, CSS, JS, vendor libraries, and image assets
├── resources/views/       # Server-rendered PHP templates (Admin dashboard, Member portal, Auth)
├── routes/                # Web (web.php) and REST API (api.php) route definitions
├── scripts/               # CLI utilities for migrations, backups, Excel imports, and tunnels
└── storage/               # Local SQL/JSON database backups and generated developer guides
```

---

## Getting Started

### Option 1: Docker Deployment (Recommended)

1. **Clone the repository:**
   ```bash
   git clone https://github.com/your-username/chama-management-system.git
   cd chama-management-system
   ```

2. **Configure environment variables:**
   ```bash
   cp .env.compose.example .env
   ```
   Update `.env` with your database credentials, application URL, and Safaricom Daraja API keys.

3. **Start the containers:**
   ```bash
   docker compose up -d --build
   ```

4. **Run database migrations:**
   ```bash
   docker compose exec app php scripts/migrate.php
   ```

### Option 2: Local LAMP / XAMPP Setup

1. Place the project directory inside your web server root (e.g., `htdocs/chama`).
2. Point your Apache VirtualHost document root to the `/public` directory.
3. Copy `.env.example` to `.env` and configure your local MySQL database connection:
   ```bash
   cp .env.example .env
   ```
4. Execute the database migrations and optional sample seeder via CLI:
   ```bash
   php scripts/migrate.php
   php scripts/seed.php
   ```

---

## M-Pesa Daraja Configuration

To enable live or sandbox M-Pesa payments:
1. Obtain your **Consumer Key**, **Consumer Secret**, **Shortcode**, and **Passkey** from the [Safaricom Developer Portal](https://developer.safaricom.co.ke/).
2. Update the Daraja variables in your `.env` file (or configure via `config/daraja.php`).
3. If developing locally, use the included tunnel scripts (`scripts/start_daraja_tunnel.ps1`) to expose your webhook endpoint (`/api/daraja/webhook`) over HTTPS for callback verification.

---

## CLI Utilities & Maintenance

The `scripts/` directory includes several operational tools for administrators:

* **Run Migrations:** `php scripts/migrate.php`
* **Manual Database Backup:** `php scripts/backup_database.php`
* **Restore Database:** `php scripts/restore_database.php`
* **Verify Ledger Integrity:** `php scripts/verify_ledger_integrity.php`
* **Import Historical Excel Ledger:** `php scripts/import_historical_excel.php`
* **Sync Member Portal Access:** `php scripts/sync_member_access.php`

---

## Documentation

Full architectural breakdowns and operational workflows are available in `storage/documentation/Chama_System_Developer_Guide.pdf` and `docs/CLOUD_DEPLOYMENT.md`.
