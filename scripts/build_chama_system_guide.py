from __future__ import annotations

import re
import zipfile
from collections import Counter, defaultdict
from datetime import datetime
from pathlib import Path
from typing import Dict, Iterable, List, Tuple
from xml.etree import ElementTree as ET

from docx import Document
from docx.enum.section import WD_ORIENT
from docx.enum.table import WD_CELL_VERTICAL_ALIGNMENT, WD_TABLE_ALIGNMENT
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml import OxmlElement
from docx.oxml.ns import qn
from docx.shared import Inches, Pt, RGBColor


ROOT = Path(r"C:\xampp\htdocs")
OUT = ROOT / "storage" / "documentation" / "Chama_System_Developer_Guide.docx"
GENERATED_ON = "25 Jul 2026"
SELF = Path(__file__).resolve()

FONT = "Calibri"
BLUE = RGBColor(46, 116, 181)
DARK_BLUE = RGBColor(31, 77, 120)
INK = RGBColor(30, 41, 59)
MUTED = RGBColor(85, 85, 85)
LIGHT_BLUE = "E8EEF5"
BORDER = "B7C4D1"


CORE = {
    "App.php": "Application kernel. Creates the Router, loads web/API route files, builds Request, and dispatches.",
    "AppLogger.php": "Structured request-aware logger writing to storage/logs/application.log.",
    "Auth.php": "Session-backed auth facade for current user, member, active chama, role checks, and owner checks.",
    "BaseModel.php": "Base data-access helper used by every model. Prepared SQL helpers also mark mutations for automatic backups.",
    "Config.php": "Loads config/*.php arrays and exposes dot-notation reads through config().",
    "Controller.php": "Base controller helper for views, JSON responses, and redirects.",
    "Csrf.php": "CSRF token creation and validation for browser forms.",
    "Database.php": "PDO singleton and transaction wrapper. Coordinates commits/rollbacks with DatabaseBackup.",
    "DatabaseBackup.php": "Automatic SQL/JSON backup writer triggered after model mutations; locks, exports, rotates, and protects backup files.",
    "Env.php": "Loads KEY=value pairs from .env into environment arrays.",
    "ErrorHandler.php": "Registers error/exception/shutdown handling and logs crashes with request context.",
    "helpers.php": "Global helpers for paths, URLs, escaping, CSRF/idempotency fields, auth shortcuts, icons, host detection, and live sync.",
    "IdempotencyConflictException.php": "Domain exception for same idempotency key with different request payload.",
    "Middleware.php": "Route middleware for guest/auth, role, owner, and owner-console-only access.",
    "PasswordHasher.php": "Password hashing facade. Prefers Argon2id, falls back to PHP defaults, supports rehash checks.",
    "Request.php": "Normalizes method, path, input, JSON, route params, headers, raw body, and idempotency key.",
    "RequestContext.php": "Provides request id and client IP for logs and audit records.",
    "Response.php": "Sends JSON, redirects, and HTML error responses.",
    "Router.php": "Registers routes, matches placeholders, runs middleware, invokes controllers, and handles 404s.",
    "Session.php": "Boots secure PHP session, flash messages, old input, and live-sync-aware flash preservation.",
    "Validator.php": "Small validator for required/email/min/numeric/date/in/same rules.",
    "View.php": "Loads resources/views templates, captures output, and wraps it in an optional layout.",
}

ROOT_FILES = {
    ".env": "Local environment file. It controls app, DB, owner-console, and Daraja credentials. Values are redacted from this guide.",
    ".env.example": "Safe environment template showing supported keys without production secrets.",
    ".htaccess": "Apache front-controller rewrite and directory-index protection.",
    "index.php": "HTTP entrypoint. Requires bootstrap/app.php, constructs App, and runs the request router.",
    "README.md": "Project overview, setup guide, feature list, API summary, backup/recovery notes, and key file index.",
}

CONFIG = {
    "app.php": "App-level config: name, env, debug, resolved URL, session name, owner-console port, timezone.",
    "database.php": "Database config consumed by Database::connection to build the PDO DSN.",
    "daraja.php": "Daraja configuration, callback URL derivation, collection mode, sandbox phone rules, and operation endpoints.",
    "backup.php": "Automatic database backup settings: enabled flag, path, retention count, and latest filenames.",
}

SCRIPTS = {
    "backup_database.php": "CLI database backup. Dumps SQL, runs ledger integrity checks, and writes metadata.",
    "backup_htdocs_to_drive.ps1": "Cloud backup worker. Zips htdocs, copies to configured drives, records progress/history/status.",
    "configure_backup_schedule.ps1": "Windows Task Scheduler setup/removal/status for supported backup frequencies.",
    "finance_cli_helpers.php": "Shared backup/restore CLI helpers: options, paths, mysqldump/mysql discovery, PDO fallback, migrations, integrity.",
    "generate_daraja_security_credential.php": "Generates Daraja security credential via DarajaClient.",
    "import_historical_excel.php": "CLI wrapper for historical workbook preview/apply imports.",
    "migrate.php": "Runs database/migrations/*.sql and refreshes ledger/accounting snapshots.",
    "open_owner_backup_console.cmd": "Command shortcut for the owner backup console launcher.",
    "open_owner_backup_console.ps1": "Starts local owner-console PHP server and opens /backups in app-like browser window.",
    "owner_console_router.php": "Router script for PHP built-in server used by owner console.",
    "restore_database.php": "CLI restore. Creates optional pre-restore backup, imports dump, migrates, verifies, reports.",
    "run_scheduled_backup.ps1": "Scheduled backup runner. Checks configured frequency before launching a cloud backup.",
    "seed.php": "Loads database/seeders/*.sql and refreshes accounting snapshots.",
    "start_apache_tunnel_watcher.cmd": "Command shortcut for the Apache tunnel watcher.",
    "start_backup_now.ps1": "Manual backup launcher invoked by the owner-console web UI.",
    "start_daraja_tunnel.ps1": "Starts a Cloudflare tunnel for local Daraja callback testing.",
    "stop_daraja_tunnel.ps1": "Stops the saved Cloudflare tunnel process.",
    "sync_member_access.php": "CLI utility to link members with user accounts.",
    "verify_ledger_integrity.php": "CLI ledger integrity verifier for all chamas or one chama.",
    "watch_apache_tunnel.ps1": "Watches Apache/tunnel health and writes tunnel watcher logs.",
}

SERVICES = {
    "AccountingService.php": "Accounting facade for opening balances, policy anchors, ledger recalculation, and finance posting.",
    "ActivityLogService.php": "Adds user/member/chama/request/IP context to ActivityLog rows.",
    "ApprovalService.php": "Approval policy and request workflow engine.",
    "AuthService.php": "Registration, login, and password-reset orchestration.",
    "BackupRunService.php": "Starts manual cloud backups and writes status state.",
    "BackupScheduleService.php": "Stores backup frequency and configures Windows Task Scheduler.",
    "BackupStatusService.php": "Reads backup schedule, running status, destinations, and history.",
    "CashbookService.php": "Builds cashbook rows and summaries from ledger/accounting data.",
    "ComplianceService.php": "Compliance/privacy settings, consent recording, activity logging, and notifications.",
    "ContributionService.php": "Records contributions, allocates dues, applies loan repayments, posts ledger rows, logs, and notifies.",
    "DarajaClient.php": "Low-level Safaricom Daraja HTTP client and token/security-credential helper.",
    "DarajaService.php": "M-Pesa orchestration: requests, callbacks, unmatched payments, reconciliation, contribution posting, callback logs.",
    "DashboardService.php": "Dashboard KPIs, recent transactions, member/loan/contribution summaries, chart payloads.",
    "DocumentVerificationService.php": "Issues and resolves public verification records for exported reports.",
    "ExpenseService.php": "Expense recording, approval checks, ledger posting, rejection, reversal linkage, logs, notifications.",
    "HistoricalLedgerImportService.php": "Imports legacy workbook rows into members, contributions, loans, and import audit tables.",
    "HistoricalLedgerWorkbookParser.php": "Parses historical workbook paid-in/paid-out rows for import.",
    "IdempotencyService.php": "Locks idempotency keys, compares request fingerprints, and replays prior successful resources.",
    "LedgerIntegrityService.php": "Verifies transaction hash chain, balances, source linkage, and allocation consistency.",
    "LedgerService.php": "Append-only ledger writer/rebuilder with running balances, costs, and hashes.",
    "LoanService.php": "Direct loans, portal requests, approvals/rejections, savings offsets, ledger entries, notifications.",
    "MemberAccessService.php": "Links members to users by email/phone and creates placeholder accounts when needed.",
    "MerryGoRoundService.php": "Rotation slots, payouts/skips, approvals, ledger rows, and notifications.",
    "MonthlyDueService.php": "Creates monthly dues, allocates contributions, rebuilds coverage, reports outstanding balances.",
    "NotificationService.php": "Creates, deduplicates, lists, counts, marks read, and dismisses notifications.",
    "PasswordResetService.php": "Issues, validates, uses, and revokes admin-generated password reset tokens.",
    "RepaymentService.php": "Records loan repayments and refreshes loan status.",
    "ReportService.php": "Member summaries, statements, legacy exports, charts, cashbook payloads, and balance sheets.",
    "TransactionDeletionService.php": "Deletes allowed fully reversed transaction bundles with snapshot logs.",
    "TransactionReversalService.php": "Creates reversal ledger entries and marks source records/allocations as reversed.",
}

MODEL_TABLES = {
    "ActivityLog.php": "activity_logs",
    "ApprovalPolicy.php": "approval_policies",
    "ApprovalRequest.php": "approval_requests, approval_actions",
    "Chama.php": "chamas",
    "ChamaAccountingSetting.php": "chama_accounting_settings",
    "ChamaLedgerState.php": "chama_ledger_states",
    "ComplianceSetting.php": "chama_compliance_settings, members",
    "Contribution.php": "contributions",
    "DarajaCallbackLog.php": "daraja_callback_logs",
    "DarajaTransaction.php": "daraja_transactions",
    "DocumentVerification.php": "document_verifications",
    "Expense.php": "expenses",
    "HistoricalImportBatch.php": "historical_import_batches",
    "HistoricalImportItem.php": "historical_import_items",
    "IdempotencyKey.php": "idempotency_keys",
    "Loan.php": "loans, repayments, transactions",
    "LoanInterestRateHistory.php": "loan_interest_rate_history",
    "Member.php": "members, users, dues, contributions, loans, repayments",
    "MemberDueAllocation.php": "member_due_allocations",
    "MemberMonthlyDue.php": "member_monthly_dues, member_due_allocations",
    "MerryGoRound.php": "merry_go_round",
    "Notification.php": "notifications, notification_deletions",
    "PasswordResetToken.php": "password_reset_tokens",
    "Repayment.php": "repayments",
    "Transaction.php": "transactions",
    "TransactionDeletionLog.php": "transaction_deletion_logs",
    "User.php": "users",
}

MIGRATIONS = {
    "001_initial_schema.sql": "Creates base database and tables for users, chamas, members, finance records, transactions, and notifications.",
    "002_daraja_integration.sql": "Adds Daraja transaction and callback log tables.",
    "003_historical_imports.sql": "Adds historical import batch/item audit tables.",
    "004_accounting_foundation.sql": "Adds accounting settings and ledger-state foundations.",
    "005_loan_request_metadata.sql": "Adds member loan-request metadata.",
    "005_reporting_and_safe_deletes.sql": "Adds reporting/deletion hardening and transaction deletion logs.",
    "006_normalize_member_request_live_fields.sql": "Normalizes member request/live fields.",
    "007_loan_disbursement_reference_fields.sql": "Adds loan disbursement reference/payment fields.",
    "008_balance_sheet_hardening_cashbook.sql": "Strengthens balance-sheet and cashbook support.",
    "009_fintech_hardening.sql": "Adds idempotency, activity logs, hash-chain ledger columns, reversals, dues, and allocations.",
    "010_legacy_finance_backfill.sql": "Backfills legacy finance rows into hardened accounting structures.",
    "011_member_due_allocation_reversal_link.sql": "Adds reversal linkage to due allocations.",
    "012_member_registration_fee_billing.sql": "Adds member registration-fee billing fields.",
    "013_document_verifications.sql": "Adds document verification table.",
    "014_requested_product_modules.sql": "Adds approvals, compliance, notification, expenses, merry-go-round, and Daraja reconciliation fields.",
    "015_notification_user_deletions.sql": "Adds per-user notification dismissal table.",
}

OWNERS = {
    "ChamaOwnerBackupConsole.cs": "C# WinForms/WebView2 source for owner backup console.",
    "ChamaOwnerBackupConsole.exe": "Compiled owner-console executable.",
    "ChamaOwnerBackupConsole.ico": "Owner-console icon.",
    "Microsoft.Web.WebView2.Core.dll": "WebView2 .NET runtime dependency.",
    "Microsoft.Web.WebView2.WinForms.dll": "WinForms WebView2 dependency.",
    "WebView2Loader.dll": "Native WebView2 loader.",
}

TABLES = [
    ("users", "Login accounts and credentials", "AuthService, Auth, MemberAccessService, PasswordResetService"),
    ("chamas", "Savings group profile and defaults", "Chama controllers/models, Auth active chama, reports"),
    ("members", "Membership, roles, identity, status, consent", "Auth roles, member portal, contributions, loans, dues, notifications"),
    ("contributions", "Payments and allocation split", "ContributionService, MonthlyDueService, RepaymentService, LedgerService"),
    ("loans", "Loan requests/approvals/disbursements", "LoanService, RepaymentService, portal, ledger, reports"),
    ("repayments", "Loan repayment records", "RepaymentService, ContributionService, reports"),
    ("expenses", "Operating expenses and approval state", "ExpenseService, approvals, ledger, cashbook"),
    ("merry_go_round", "Rotation slots and payout status", "MerryGoRoundService, approvals, ledger"),
    ("transactions", "Append-only financial ledger", "LedgerService, AccountingService, reports, audit, reversals"),
    ("chama_ledger_states", "Running ledger anchor per chama", "LedgerService, LedgerIntegrityService"),
    ("chama_accounting_settings", "Opening balance and policy cutover", "AccountingService, ReportService, CashbookService"),
    ("idempotency_keys", "Replay-safe financial write registry", "IdempotencyService and finance services"),
    ("activity_logs", "Audit trail", "ActivityLogService and audit screens"),
    ("daraja_transactions", "M-Pesa operation lifecycle", "DarajaService, DarajaClient, controllers"),
    ("daraja_callback_logs", "Raw Daraja callback audit", "DarajaWebhookController, DarajaService"),
    ("document_verifications", "Public export verification", "DocumentVerificationService, Report API"),
    ("approval_policies/actions/requests", "Approval workflow", "ApprovalService and product services"),
    ("notifications/notification_deletions", "Alerts and per-user dismissals", "NotificationService, layouts/app.php"),
]

MODULES = [
    ("Bootstrap and Routing", "Apache rewrites unknown paths to index.php. index.php loads bootstrap/app.php, which defines BASE_PATH, helpers, autoloader, .env, config, timezone, Session, RequestContext, and ErrorHandler. App loads routes/web.php and routes/api.php into Router. Router matches method/path, binds params, runs Middleware, and invokes controllers."),
    ("Authentication and Roles", "AuthController/AuthApiController call AuthService. AuthService uses User, PasswordHasher, MemberAccessService, and PasswordResetService. Auth stores auth_user_id and active_chama_id in Session. Middleware checks Auth::check, Auth::hasRole, Auth::isSystemOwner, and is_owner_console_request."),
    ("Chama and Member Management", "Chama controllers write Chama, creator Member, LoanInterestRateHistory, and AccountingService opening balances. Member controllers write Member records, link users through MemberAccessService, and ensure dues through MonthlyDueService."),
    ("Contributions and Dues", "ContributionService is the center: it locks the member, creates Contribution, allocates dues, can apply loan repayments, posts through AccountingService/LedgerService, logs ActivityLog, and sends Notification rows."),
    ("Loans and Repayments", "LoanService handles direct disbursements, portal requests, approvals, rejections, savings offsets, ledger entries, notifications, and approvals. RepaymentService validates open loans, records repayments, posts ledger entries, and updates loan statuses."),
    ("Ledger and Integrity", "LedgerService maintains append-only transactions, running balances, cumulative costs, and transaction hashes. AccountingService acts as the finance facade. LedgerIntegrityService recalculates and verifies balances, hash chain, source links, and allocation mismatches."),
    ("Reports and Exports", "ReportService builds member summaries, statements, legacy CSV/XLS matrices, chart payloads, and balance sheets. CashbookService builds cashbook rows. app.js turns prepared payloads into PNG/PDF downloads and calls DocumentVerificationService through the Report API."),
    ("Daraja M-Pesa", "DarajaController/API start operations through DarajaService, which creates daraja_transactions and calls DarajaClient. Public callback routes call DarajaService. Successful STK/C2B contribution callbacks become idempotent ContributionService records."),
    ("Backups and Owner Console", "DatabaseBackup writes SQL/JSON snapshots after mutations. CLI scripts provide explicit backup/restore/verify. The C#/WebView2 owner console starts a local PHP server on 127.0.0.1:8765 and opens /backups, guarded by owner and owner-console middleware."),
]


def rpath(path: Path) -> str:
    return path.relative_to(ROOT).as_posix()


def read_text(path: Path) -> str:
    try:
        return path.read_text(encoding="utf-8", errors="ignore")
    except Exception:
        return ""


def methods(text: str) -> List[str]:
    return re.findall(r"public\s+function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(", text)


def funcs(text: str) -> List[str]:
    return re.findall(r"(?:^|\n)\s*function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(", text)


def uses(text: str) -> List[str]:
    found = re.findall(r"^use\s+App\\([^;]+);", text, flags=re.MULTILINE)
    return sorted({item.split("\\")[-1] for item in found})


def new_classes(text: str) -> List[str]:
    found = re.findall(r"new\s+([A-Z][A-Za-z0-9_]+)\s*\(", text)
    ignore = {"DateTime", "DateTimeImmutable", "RuntimeException", "PDO", "PDOException"}
    return sorted({x for x in found if x not in ignore})


def js_functions(text: str) -> List[str]:
    return re.findall(r"(?:^|\n)\s*(?:async\s+)?function\s+([A-Za-z_][A-Za-z0-9_]*)\s*\(", text)


def routes(path: Path) -> List[dict]:
    text = read_text(path)
    pattern = re.compile(
        r"\$router->(get|post|put|delete)\(\s*'([^']+)'\s*,\s*\[([A-Za-z0-9_\\]+)::class\s*,\s*'([^']+)'\]\s*(?:,\s*(\[[^\)]*?\]))?\s*\);",
        flags=re.DOTALL,
    )
    out = []
    for method, uri, controller, action, middleware in pattern.findall(text):
        mw = ", ".join(re.findall(r"'([^']+)'", middleware)) if middleware else "none"
        out.append({"method": method.upper(), "uri": uri, "controller": controller.split("\\")[-1], "action": action, "middleware": mw})
    return out


def sql_tables(path: Path) -> List[str]:
    text = read_text(path)
    found = re.findall(r"(?:CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?|ALTER\s+TABLE\s+)`?([A-Za-z0-9_]+)`?", text, flags=re.IGNORECASE)
    return sorted(set(found))


def all_files() -> List[Path]:
    files = [p for p in ROOT.rglob("*") if p.is_file() and p.resolve() != SELF]
    out_parent = OUT.parent.resolve()
    return sorted([p for p in files if not str(p.resolve()).startswith(str(out_parent))], key=lambda p: rpath(p).lower())


def category(path: Path) -> str:
    r = rpath(path)
    if r.startswith("app/Core/"):
        return "Core"
    if r.startswith("app/Controllers/Api/"):
        return "API Controllers"
    if r.startswith("app/Controllers/"):
        return "Web Controllers"
    if r.startswith("app/Models/"):
        return "Models"
    if r.startswith("app/Services/"):
        return "Services"
    if r.startswith("resources/views/"):
        return "Views"
    if r.startswith("public/"):
        return "Public Assets"
    if r.startswith("scripts/"):
        return "Scripts"
    if r.startswith("database/"):
        return "Migrations and Seeders"
    if r.startswith("DB/"):
        return "Database Table Dumps"
    if r.startswith("config/"):
        return "Config"
    if r.startswith("routes/"):
        return "Routes"
    if r.startswith("bootstrap/"):
        return "Bootstrap"
    if r.startswith("owner-console/"):
        return "Owner Console"
    if r.startswith("storage/owner-console-webview/"):
        return "Storage: WebView2 Profile"
    if r.startswith("storage/"):
        return "Storage: Runtime Data"
    if "/" not in r:
        return "Root"
    return "Other"


def storage_role(r: str) -> str:
    if r.startswith("storage/owner-console-webview/"):
        return "Generated Microsoft Edge WebView2 profile/cache/runtime data for the owner console. Created and consumed by WebView2, not business logic."
    if r.startswith("storage/logs/"):
        return "Runtime log or pid file written by application, tunnel, backup, Apache watcher, or owner-console processes."
    if r.startswith("storage/cache/daraja_token_"):
        return "Daraja OAuth token cache written/read by DarajaClient. Sensitive runtime cache."
    if r.startswith("storage/backups/database/") and r.endswith(".sql"):
        return "Database SQL backup artifact generated by DatabaseBackup or backup scripts."
    if r.startswith("storage/backups/database/") and r.endswith(".json"):
        return "Database backup metadata/JSON artifact generated by DatabaseBackup or backup scripts."
    if r.startswith("storage/backups/htdocs/"):
        return "Cloud backup schedule/status/history/lock artifact read by BackupStatusService and PowerShell backup scripts."
    if r.startswith("storage/backups/") and (r.endswith(".sql") or r.endswith(".json")):
        return "Older/manual database backup or metadata artifact."
    if r == "storage/.htaccess":
        return "Apache protection file for storage directory."
    return "Runtime/generated storage artifact."


def describe(path: Path, by_controller: Dict[str, List[str]]) -> Tuple[str, str, str]:
    r = rpath(path)
    name = path.name
    cat = category(path)
    text = read_text(path) if path.suffix.lower() in {".php", ".sql", ".ps1", ".cmd", ".cs", ".js", ".css", ".md"} and path.stat().st_size < 300000 else ""

    if cat == "Root":
        role = ROOT_FILES.get(name, "Root-level project file.")
        comm = "Loaded directly by the web server/bootstrap/setup flow or read by developers."
    elif cat == "Bootstrap":
        role = "Bootstraps BASE_PATH, helpers, autoloading, env/config, timezone, session, request context, and errors."
        comm = "Required by index.php and CLI scripts; loads app/Core helpers and config/*.php."
    elif cat == "Config":
        role = CONFIG.get(name, "Configuration array consumed through config().")
        comm = "Loaded by Config::bootstrap and consumed by core, services, scripts, and views."
    elif cat == "Routes":
        rs = routes(path)
        role = f"Defines {len(rs)} HTTP routes, controller actions, and middleware stacks."
        comm = "Required by App::__construct; Router dispatches matching requests to these controller methods."
    elif cat == "Core":
        role = CORE.get(name, "Core framework utility used across the MVC application.")
        deps = uses(text) + new_classes(text)
        api = methods(text) or funcs(text)
        comm = "Direct dependencies: " + (", ".join(deps[:12]) if deps else "none parsed") + ". Key methods/functions: " + (", ".join(api[:16]) if api else "none parsed") + "."
    elif cat in {"Web Controllers", "API Controllers"}:
        api = methods(text)
        deps = uses(text) + new_classes(text)
        rs = by_controller.get(path.stem, [])
        role = ("JSON API controller" if cat == "API Controllers" else "Browser controller") + " that validates requests, calls services/models, and returns JSON, views, or redirects."
        comm = "Routes: " + ("; ".join(rs[:6]) if rs else "not mapped") + (("..." if len(rs) > 6 else "")) + ". Calls/uses: " + (", ".join(sorted(set(deps))[:14]) if deps else "none parsed") + ". Actions: " + (", ".join(api[:14]) if api else "none parsed") + "."
    elif cat == "Models":
        api = methods(text)
        tables = MODEL_TABLES.get(name, path.stem.lower())
        role = f"Data-access model for {tables}."
        comm = "Extends BaseModel, communicates with MySQL through PDO. Public methods: " + (", ".join(api[:18]) if api else "none parsed") + "."
    elif cat == "Services":
        api = methods(text)
        deps = uses(text) + new_classes(text)
        role = SERVICES.get(name, "Domain service coordinating models, transactions, logs, notifications, and ledger effects.")
        comm = "Public API: " + (", ".join(api[:16]) if api else "none parsed") + ". Coordinates: " + (", ".join(sorted(set(deps))[:18]) if deps else "none parsed") + ("; uses Database::transaction." if "Database::transaction" in text else ".")
    elif cat == "Views":
        view = r.replace("resources/views/", "")
        role = f"PHP template/partial for {view}."
        if name == "app.php":
            role = "Authenticated layout with sidebar/topbar, navigation, notification count, modals, live-sync region, and asset loading."
        elif name == "guest.php":
            role = "Guest/auth layout with welcome shell, alerts, Bootstrap, app.css, and app.js."
        elif name == "alerts.php":
            role = "Flash alert partial rendered as toast markup."
        comm = "Rendered by controllers through View::render or included by layouts/partials. Uses helpers such as e(), url(), csrf_field(), idempotency_field(), format_money(), and app.js data attributes."
    elif cat == "Public Assets":
        if r == "public/assets/js/app.js":
            api = js_functions(text)
            role = "Main browser behavior bundle for shell navigation, modals, async live forms, live sync, charts, report exports, PDFs, QR codes, and downloads."
            comm = "Loaded by layouts/app.php and layouts/guest.php. Talks to endpoints with fetch. Major functions: " + ", ".join(api[:32]) + ("..." if len(api) > 32 else "") + "."
        elif "vendor" in r:
            role = "Third-party browser library used lazily by app.js for exports, PDFs, tables, screenshots, or QR codes."
            comm = "Loaded by app.js only when a feature needs it."
        elif r.endswith(".css"):
            role = "Main app stylesheet for layouts, pages, finance tables, cards, toasts, modals, live sync, reports, and responsive behavior."
            comm = "Linked by app and guest layouts; class names are emitted by resources/views templates."
        else:
            role = "Public image/logo asset."
            comm = "Referenced through asset() in layouts and payment/Daraja views."
    elif cat == "Scripts":
        role = SCRIPTS.get(name, "Operational script for setup, backup, restore, import, tunnel, or console tasks.")
        api = funcs(text)
        ps_api = re.findall(r"function\s+([A-Za-z0-9_-]+)", text) if path.suffix.lower() == ".ps1" else []
        deps = uses(text)
        comm = "Uses App classes: " + (", ".join(deps[:12]) if deps else "none parsed") + ". Helper functions: " + (", ".join((api or ps_api)[:14]) if (api or ps_api) else "none parsed") + "."
    elif cat == "Migrations and Seeders":
        if r.startswith("database/migrations/"):
            role = MIGRATIONS.get(name, "Database schema migration.")
            comm = "Executed by scripts/migrate.php. Affects tables: " + (", ".join(sql_tables(path)) or "not parsed") + "."
        else:
            role = "Sample data seeder for local/development accounts and finance records."
            comm = "Executed by scripts/seed.php after migrations, then AccountingService refreshes ledger/accounting anchors."
    elif cat == "Database Table Dumps":
        role = f"Per-table SQL dump snapshot for {name}. May contain live/exported data and must be handled as sensitive."
        comm = "Not loaded automatically by runtime. Supports manual restore/comparison/investigation. Parsed tables: " + (", ".join(sql_tables(path)) or name.replace(".sql", "")) + "."
    elif cat == "Owner Console":
        role = OWNERS.get(name, "Owner console runtime/build artifact.")
        comm = "Used by owner console launch scripts or executable. Communicates with /backups via http://127.0.0.1:8765."
    elif cat.startswith("Storage"):
        role = storage_role(r)
        comm = "Runtime artifact. Read or written by app/scripts/runtime; do not edit manually except during controlled recovery or cleanup."
    else:
        role = "Project file discovered in the scan."
        comm = "Review nearby folder conventions to identify producer/consumer."

    meta = f"{path.stat().st_size:,} bytes; modified {datetime.fromtimestamp(path.stat().st_mtime):%Y-%m-%d %H:%M}."
    return role, comm, meta


def set_run_font(run, size=None, color=None, bold=None, name=FONT):
    run.font.name = name
    run._element.get_or_add_rPr().rFonts.set(qn("w:ascii"), name)
    run._element.get_or_add_rPr().rFonts.set(qn("w:hAnsi"), name)
    if size is not None:
        run.font.size = Pt(size)
    if color is not None:
        run.font.color.rgb = color
    if bold is not None:
        run.bold = bold


def cell_shading(cell, fill):
    tc_pr = cell._tc.get_or_add_tcPr()
    shd = tc_pr.find(qn("w:shd"))
    if shd is None:
        shd = OxmlElement("w:shd")
        tc_pr.append(shd)
    shd.set(qn("w:fill"), fill)


def cell_margins(cell, top=80, start=120, bottom=80, end=120):
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_mar = tc_pr.first_child_found_in("w:tcMar")
    if tc_mar is None:
        tc_mar = OxmlElement("w:tcMar")
        tc_pr.append(tc_mar)
    for side, val in (("top", top), ("start", start), ("bottom", bottom), ("end", end)):
        node = tc_mar.find(qn(f"w:{side}"))
        if node is None:
            node = OxmlElement(f"w:{side}")
            tc_mar.append(node)
        node.set(qn("w:w"), str(val))
        node.set(qn("w:type"), "dxa")


def set_width(cell, dxa):
    tc_pr = cell._tc.get_or_add_tcPr()
    tc_w = tc_pr.find(qn("w:tcW"))
    if tc_w is None:
        tc_w = OxmlElement("w:tcW")
        tc_pr.append(tc_w)
    tc_w.set(qn("w:w"), str(dxa))
    tc_w.set(qn("w:type"), "dxa")


def table_geometry(table, widths, indent=120):
    table.autofit = False
    table.alignment = WD_TABLE_ALIGNMENT.LEFT
    tbl_pr = table._tbl.tblPr
    tbl_w = tbl_pr.find(qn("w:tblW")) or OxmlElement("w:tblW")
    if tbl_w.getparent() is None:
        tbl_pr.append(tbl_w)
    tbl_w.set(qn("w:w"), str(sum(widths)))
    tbl_w.set(qn("w:type"), "dxa")
    tbl_ind = tbl_pr.find(qn("w:tblInd")) or OxmlElement("w:tblInd")
    if tbl_ind.getparent() is None:
        tbl_pr.append(tbl_ind)
    tbl_ind.set(qn("w:w"), str(indent))
    tbl_ind.set(qn("w:type"), "dxa")
    old_grid = table._tbl.tblGrid
    if old_grid is not None:
        table._tbl.remove(old_grid)
    grid = OxmlElement("w:tblGrid")
    for width in widths:
        col = OxmlElement("w:gridCol")
        col.set(qn("w:w"), str(width))
        grid.append(col)
    table._tbl.insert(1, grid)
    for row in table.rows:
        for i, cell in enumerate(row.cells):
            set_width(cell, widths[min(i, len(widths) - 1)])
            cell_margins(cell)
            cell.vertical_alignment = WD_CELL_VERTICAL_ALIGNMENT.CENTER


def table_borders(table):
    tbl_pr = table._tbl.tblPr
    borders = tbl_pr.find(qn("w:tblBorders")) or OxmlElement("w:tblBorders")
    if borders.getparent() is None:
        tbl_pr.append(borders)
    for edge in ("top", "left", "bottom", "right", "insideH", "insideV"):
        node = borders.find(qn(f"w:{edge}")) or OxmlElement(f"w:{edge}")
        if node.getparent() is None:
            borders.append(node)
        node.set(qn("w:val"), "single")
        node.set(qn("w:sz"), "4")
        node.set(qn("w:space"), "0")
        node.set(qn("w:color"), BORDER)


def format_cell(cell, header=False, size=8.4, mono=False):
    for p in cell.paragraphs:
        p.paragraph_format.space_before = Pt(0)
        p.paragraph_format.space_after = Pt(2)
        p.paragraph_format.line_spacing = 1.05
        for run in p.runs:
            set_run_font(run, size=size, color=RGBColor(0, 0, 0) if header else INK, bold=header, name="Consolas" if mono else FONT)


def add_table(doc, headers, rows, widths, size=8.4, mono_cols: Iterable[int] = ()):
    mono_cols = set(mono_cols)
    table = doc.add_table(rows=1, cols=len(headers))
    table.style = "Table Grid"
    for i, h in enumerate(headers):
        cell = table.rows[0].cells[i]
        cell.text = h
        cell_shading(cell, LIGHT_BLUE)
        format_cell(cell, header=True, size=8.2)
    for row in rows:
        cells = table.add_row().cells
        for i, value in enumerate(row):
            cells[i].text = str(value)
            format_cell(cells[i], size=size, mono=i in mono_cols)
    table_geometry(table, widths)
    table_borders(table)
    return table


def para(doc, text="", size=11, color=INK, bold=False, align=None):
    p = doc.add_paragraph()
    p.paragraph_format.space_before = Pt(0)
    p.paragraph_format.space_after = Pt(6)
    p.paragraph_format.line_spacing = 1.25
    if align is not None:
        p.alignment = align
    run = p.add_run(text)
    set_run_font(run, size=size, color=color, bold=bold)
    return p


def setup_doc(doc):
    sec = doc.sections[0]
    sec.orientation = WD_ORIENT.PORTRAIT
    sec.page_width = Inches(8.5)
    sec.page_height = Inches(11)
    sec.top_margin = sec.bottom_margin = sec.left_margin = sec.right_margin = Inches(1)
    sec.header_distance = Inches(0.492)
    sec.footer_distance = Inches(0.492)
    styles = doc.styles
    normal = styles["Normal"]
    normal.font.name = FONT
    normal._element.rPr.rFonts.set(qn("w:ascii"), FONT)
    normal._element.rPr.rFonts.set(qn("w:hAnsi"), FONT)
    normal.font.size = Pt(11)
    normal.paragraph_format.space_before = Pt(0)
    normal.paragraph_format.space_after = Pt(6)
    normal.paragraph_format.line_spacing = 1.25
    for name, size, color, before, after in [
        ("Heading 1", 16, BLUE, 18, 10),
        ("Heading 2", 13, BLUE, 14, 7),
        ("Heading 3", 12, DARK_BLUE, 10, 5),
    ]:
        st = styles[name]
        st.font.name = FONT
        st._element.rPr.rFonts.set(qn("w:ascii"), FONT)
        st._element.rPr.rFonts.set(qn("w:hAnsi"), FONT)
        st.font.size = Pt(size)
        st.font.color.rgb = color
        st.font.bold = True
        st.paragraph_format.space_before = Pt(before)
        st.paragraph_format.space_after = Pt(after)
        st.paragraph_format.line_spacing = 1.25
    head = sec.header.paragraphs[0]
    head.alignment = WD_ALIGN_PARAGRAPH.RIGHT
    set_run_font(head.add_run(r"C:\xampp\htdocs"), size=8.5, color=MUTED)
    foot = sec.footer.paragraphs[0]
    foot.alignment = WD_ALIGN_PARAGRAPH.CENTER
    set_run_font(foot.add_run("Chama Management System Developer Guide"), size=8.5, color=MUTED)


def add_title(doc, file_count, source_count, runtime_count):
    for _ in range(5):
        para(doc, "")
    para(doc, "Developer Reference Guide", size=11, color=DARK_BLUE, bold=True, align=WD_ALIGN_PARAGRAPH.CENTER)
    para(doc, "Chama Management System", size=28, color=RGBColor(0, 0, 0), bold=True, align=WD_ALIGN_PARAGRAPH.CENTER)
    para(doc, "File-by-file architecture, communication map, and operational guide", size=13.5, color=MUTED, align=WD_ALIGN_PARAGRAPH.CENTER)
    rows = [
        ["System folder", str(ROOT)],
        ["Generated", GENERATED_ON],
        ["Scope", f"{file_count} files discovered: {source_count} app/source/config files and {runtime_count} runtime/generated/storage artifacts."],
        ["Safety", "Secrets, live database rows, logs, tokens, and backup contents are described by purpose but not reproduced."],
        ["Preset", "compact_reference_guide: US Letter portrait, 1 inch margins, Calibri 11 pt body, compact headings, explicit table geometry."],
    ]
    add_table(doc, ["Field", "Value"], rows, [2700, 6660], size=9)
    doc.add_page_break()


def add_architecture(doc, files, all_routes):
    doc.add_heading("How To Read This Guide", 1)
    para(doc, "This guide is for developers joining or maintaining the Chama Management system. It begins with architecture and communication paths, then covers modules, routes, database relationships, and an exhaustive file inventory.")
    para(doc, "Runtime/generated files are included because the whole folder was requested. They are identified as artifacts and explained by producer/consumer instead of being treated as business logic.")
    para(doc, "Sensitive files such as .env, SQL backups, Daraja token caches, and logs are documented by role only. Do not copy their contents into tickets, commits, screenshots, or external docs.")

    doc.add_heading("System Snapshot", 1)
    counts = Counter(category(p) for p in files)
    add_table(doc, ["Area", "Files"], [[k, str(v)] for k, v in sorted(counts.items())], [5200, 4160], size=9)
    para(doc, "Stack: plain PHP MVC, MySQL/MariaDB through PDO, server-rendered PHP views, Bootstrap 5, custom CSS/JavaScript, Daraja M-Pesa, Windows PowerShell backup automation, and a C#/WebView2 owner backup console.")

    doc.add_heading("Request Lifecycle And Communication Map", 1)
    add_table(doc, ["Layer", "How it communicates"], [
        ["Apache/.htaccess", "Rewrites non-file/non-directory paths to index.php and blocks directory indexes."],
        ["index.php", "Loads bootstrap/app.php and runs App."],
        ["bootstrap/app.php", "Loads helpers, autoloader, .env, config, session, request context, and errors."],
        ["App/Router", "Load web/API routes, match method/path, bind params, run middleware, invoke controller."],
        ["Middleware", "Enforces guest/auth, role, owner, and owner-console-only gates."],
        ["Controllers", "Read Request input, validate CSRF where needed, call services/models, return views/redirects/JSON."],
        ["Services", "Own transactions and cross-model workflows: ledger, idempotency, Daraja, reports, backups, approvals."],
        ["Models", "Run prepared SQL through BaseModel and Database; mutating calls mark DatabaseBackup."],
        ["Views/assets", "View::render loads templates into layouts; app.js enriches forms, live sync, exports, charts, QR/PDF."],
        ["Storage/logs", "DatabaseBackup, backup scripts, DarajaClient, AppLogger, owner console, and WebView2 create artifacts."],
    ], [2500, 6860], size=9)

    doc.add_heading("Primary Cross-File Contracts", 1)
    add_table(doc, ["Contract", "Developer meaning"], [
        ["Active chama", "Auth::activeChamaId() and active_chama() depend on Session, Member, and Chama. Most writes reject missing active chama."],
        ["Roles", "members.access_role drives middleware and navigation. Admin/treasurer see finance tools; member sees self-service portal."],
        ["CSRF", "Browser forms include csrf_field(); controllers validate through Csrf::validate()."],
        ["Idempotency", "Financial POSTs include idempotency field/header; services use IdempotencyService and idempotency_keys."],
        ["Ledger", "Domain rows live in source tables; accounting movement lives in transactions with source_type/source_id links."],
        ["Live sync", "layouts/app.php wraps data-live-sync-region; app.js reloads the region with ?__live=1 and preserves UI state."],
        ["Daraja callbacks", "Public API callbacks enter DarajaWebhookController and are processed only through DarajaService."],
        ["Backups", "BaseModel mutations mark DatabaseBackup; owner console and CLI scripts create explicit backups/restores."],
    ], [2200, 7160], size=9)

    doc.add_heading("Module Deep Dive", 1)
    for title, body in MODULES:
        doc.add_heading(title, 2)
        para(doc, body)

    doc.add_heading("Database Relationship Map", 1)
    para(doc, "The data model is centered on users, chamas, members, and transactions. Source tables capture business events. The transactions ledger links back to those source records and maintains running balance/hash-chain integrity.")
    add_table(doc, ["Table", "Purpose", "Main communicating files"], TABLES, [2100, 3300, 3960], size=8.4)

    doc.add_heading("Route Reference", 1)
    doc.add_heading("Web Routes", 2)
    web = [[r["method"], r["uri"], f"{r['controller']}::{r['action']}", r["middleware"]] for r in all_routes if not r["uri"].startswith("/api")]
    add_table(doc, ["Method", "URI", "Controller action", "Middleware"], web, [900, 2600, 3300, 2560], size=8.2, mono_cols=(1,))
    doc.add_heading("API Routes", 2)
    api = [[r["method"], r["uri"], f"{r['controller']}::{r['action']}", r["middleware"]] for r in all_routes if r["uri"].startswith("/api")]
    add_table(doc, ["Method", "URI", "Controller action", "Middleware"], api, [900, 3000, 3100, 2360], size=8.2, mono_cols=(1,))


def add_files(doc, files, by_controller):
    doc.add_page_break()
    doc.add_heading("File-By-File Reference", 1)
    para(doc, r"Every file discovered under C:\xampp\htdocs is accounted for below. The Communication column explains what loads, calls, reads, writes, or depends on that file.")
    grouped = defaultdict(list)
    for p in files:
        grouped[category(p)].append(p)
    order = [
        "Root", "Bootstrap", "Config", "Routes", "Core", "Web Controllers", "API Controllers", "Models", "Services",
        "Views", "Public Assets", "Scripts", "Migrations and Seeders", "Database Table Dumps", "Owner Console",
        "Storage: Runtime Data", "Storage: WebView2 Profile", "Other",
    ]
    for cat in order:
        group = grouped.get(cat, [])
        if not group:
            continue
        doc.add_heading(cat, 2)
        if cat == "Storage: WebView2 Profile":
            para(doc, "These files are generated by Microsoft Edge WebView2 for the owner-console embedded browser. They include cache, preferences, history/session stores, component metadata, shader caches, dictionaries, and lock/log files.")
        if cat == "Database Table Dumps":
            para(doc, "These are exported table-level SQL snapshots. Treat them as sensitive because they can contain real user/member/finance rows.")
        if cat == "Storage: Runtime Data":
            para(doc, "These runtime files are written by logs, backups, status tracking, Daraja token caching, and operational scripts.")
        for p in group:
            role, comm, meta = describe(p, by_controller)
            if cat == "Storage: WebView2 Profile":
                role = "WebView2 generated profile/cache/runtime file."
                comm = "Created and read by the owner console WebView2 runtime; not application business logic."
            entry = doc.add_paragraph()
            entry.paragraph_format.space_before = Pt(0)
            entry.paragraph_format.space_after = Pt(3)
            entry.paragraph_format.line_spacing = 1.05
            file_run = entry.add_run(f"{rpath(p)}: ")
            set_run_font(file_run, name="Consolas", size=7.4, color=DARK_BLUE, bold=True)
            body_run = entry.add_run(f"Function: {role} Communication: {comm} Metadata: {meta}")
            set_run_font(body_run, size=7.4)


def add_ops(doc):
    doc.add_page_break()
    doc.add_heading("Developer Operating Notes", 1)
    add_table(doc, ["Task", "Recommended path"], [
        ["Add a finance write", "Put business rules in a service, wrap in Database::transaction, require idempotency, write source rows, post through AccountingService/LedgerService, then log/notify."],
        ["Add a page", "Add route in routes/web.php, controller method, service/model calls, a resources/views template, and use layouts/app.php unless it is guest-facing."],
        ["Add an API endpoint", "Add route in routes/api.php, enforce auth/role middleware, call the same service as the web flow, return Controller::json."],
        ["Change schema", "Add a new numbered migration, run scripts/migrate.php, update model/service code, and verify ledger if finance tables changed."],
        ["Change ledger logic", "Update LedgerService/AccountingService carefully, rebuild ledgers, run verify_ledger_integrity.php, inspect /audit."],
        ["Change Daraja", "Keep HTTP/API concerns in DarajaClient and domain reconciliation in DarajaService. Preserve callback logs and idempotency."],
        ["Change reports", "Keep calculations in ReportService/CashbookService. Views and app.js should render/export prepared payloads."],
        ["Backups", "Owner backup UI requires local owner console on port 8765. Do not expose /backups publicly without revisiting middleware."],
        ["Secrets", ".env, storage/cache tokens, DB dumps, and logs may contain sensitive values. Do not commit/share them."],
    ], [2200, 7160], size=9)
    doc.add_heading("Verification Commands", 1)
    add_table(doc, ["Need", "Command"], [
        ["Run migrations", r"C:\xampp\php\php.exe C:\xampp\htdocs\scripts\migrate.php"],
        ["Seed sample data", r"C:\xampp\php\php.exe C:\xampp\htdocs\scripts\seed.php"],
        ["Verify ledger integrity", r"C:\xampp\php\php.exe C:\xampp\htdocs\scripts\verify_ledger_integrity.php"],
        ["Backup database", r"C:\xampp\php\php.exe C:\xampp\htdocs\scripts\backup_database.php"],
        ["Restore database", r"C:\xampp\php\php.exe C:\xampp\htdocs\scripts\restore_database.php --file=C:\path\backup.sql"],
        ["Open owner console", r"C:\xampp\htdocs\scripts\open_owner_backup_console.cmd"],
    ], [2400, 6960], size=8.8, mono_cols=(1,))


def audit(path: Path) -> Tuple[int, int]:
    with zipfile.ZipFile(path) as zf:
        xml = zf.read("word/document.xml")
    root = ET.fromstring(xml)
    ns = {"w": "http://schemas.openxmlformats.org/wordprocessingml/2006/main"}
    return len(root.findall(".//w:tbl", ns)), len(root.findall(".//w:p", ns))


def main():
    files = all_files()
    all_routes = routes(ROOT / "routes" / "web.php") + routes(ROOT / "routes" / "api.php")
    by_controller = defaultdict(list)
    for route in all_routes:
        by_controller[route["controller"]].append(f"{route['method']} {route['uri']} -> {route['action']} [{route['middleware']}]")
    source_cats = {
        "Root", "Bootstrap", "Config", "Routes", "Core", "Web Controllers", "API Controllers", "Models", "Services",
        "Views", "Public Assets", "Scripts", "Migrations and Seeders", "Database Table Dumps", "Owner Console", "Other",
    }
    source_count = sum(1 for f in files if category(f) in source_cats)
    runtime_count = len(files) - source_count

    doc = Document()
    setup_doc(doc)
    doc.core_properties.title = "Chama Management System Developer Guide"
    doc.core_properties.subject = "File-by-file architecture and communication reference"
    doc.core_properties.author = "OpenAI Codex"
    doc.core_properties.comments = "Generated from local workspace scan. Secrets and live backup row contents are not reproduced."
    add_title(doc, len(files), source_count, runtime_count)
    add_architecture(doc, files, all_routes)
    add_files(doc, files, by_controller)
    add_ops(doc)

    OUT.parent.mkdir(parents=True, exist_ok=True)
    doc.save(OUT)
    tbls, paras = audit(OUT)
    print(f"DOCX created: {OUT}")
    print(f"Files documented: {len(files)}")
    print(f"Routes documented: {len(all_routes)}")
    print(f"Tables in DOCX: {tbls}; paragraphs: {paras}")


if __name__ == "__main__":
    main()
