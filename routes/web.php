<?php

declare(strict_types=1);

use App\Controllers\AuthController;
use App\Controllers\AuditController;
use App\Controllers\BackupController;
use App\Controllers\CashbookController;
use App\Controllers\ChamaController;
use App\Controllers\ApprovalController;
use App\Controllers\ComplianceController;
use App\Controllers\ContributionController;
use App\Controllers\DarajaController;
use App\Controllers\DashboardController;
use App\Controllers\BalanceSheetController;
use App\Controllers\DocumentVerificationController;
use App\Controllers\ExpenseController;
use App\Controllers\LedgerController;
use App\Controllers\LoanController;
use App\Controllers\MemberController;
use App\Controllers\MemberPortalController;
use App\Controllers\MerryGoRoundController;
use App\Controllers\NotificationController;
use App\Controllers\ReportsController;
use App\Controllers\SettingsController;
use App\Core\Database;
use App\Core\Response;

$router->get('/health', static function (): void {
    Response::json(['status' => 'ok']);
});

$router->get('/ready', static function (): void {
    try {
        Database::connection()->query('SELECT 1 FROM users LIMIT 1');
        Response::json(['status' => 'ready']);
    } catch (\Throwable) {
        Response::json(['status' => 'unavailable'], 503);
    }
});

$router->get('/', [DashboardController::class, 'home']);
$router->get('/login', [AuthController::class, 'showLogin'], ['guest']);
$router->post('/login', [AuthController::class, 'login'], ['guest']);
$router->get('/forgot-password', [AuthController::class, 'showForgotPassword'], ['guest']);
$router->post('/forgot-password', [AuthController::class, 'forgotPassword'], ['guest']);
$router->get('/register', [AuthController::class, 'showRegister'], ['guest']);
$router->post('/register', [AuthController::class, 'register'], ['guest']);
$router->post('/logout', [AuthController::class, 'logout'], ['auth']);

$router->get('/dashboard', [DashboardController::class, 'index'], ['auth']);
$router->get('/settings', [SettingsController::class, 'index'], ['auth']);
$router->post('/settings/password', [SettingsController::class, 'updatePassword'], ['auth']);
$router->post('/settings/backups/schedule', [BackupController::class, 'saveSchedule'], ['auth', 'owner', 'owner-console']);
$router->post('/settings/backups/run', [BackupController::class, 'runNow'], ['auth', 'owner', 'owner-console']);
$router->get('/settings/backups/status', [BackupController::class, 'status'], ['auth', 'owner', 'owner-console']);
$router->get('/chama', [ChamaController::class, 'index'], ['auth']);
$router->post('/chama', [ChamaController::class, 'store'], ['auth']);
$router->put('/chama/{id}', [ChamaController::class, 'update'], ['auth', 'role:admin,treasurer']);
$router->post('/chama/{id}/accounting-settings', [ChamaController::class, 'saveAccountingSettings'], ['auth', 'role:admin,treasurer']);

$router->get('/members', [MemberController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/members', [MemberController::class, 'store'], ['auth', 'role:admin,treasurer']);
$router->put('/members/{id}', [MemberController::class, 'update'], ['auth', 'role:admin,treasurer']);
$router->post('/members/{id}/issue-reset', [MemberController::class, 'issueResetToken'], ['auth', 'role:admin,treasurer']);

$router->get('/contributions', [ContributionController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/contributions', [ContributionController::class, 'store'], ['auth', 'role:admin,treasurer']);

$router->get('/notifications', [NotificationController::class, 'index'], ['auth']);
$router->post('/notifications/read-all', [NotificationController::class, 'markAllRead'], ['auth']);
$router->post('/notifications/{id}/read', [NotificationController::class, 'markRead'], ['auth']);
$router->delete('/notifications/{id}', [NotificationController::class, 'destroy'], ['auth']);

$router->get('/loans', [LoanController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/loans', [LoanController::class, 'store'], ['auth', 'role:admin,treasurer']);
$router->post('/loans/{id}/approve', [LoanController::class, 'approve'], ['auth', 'role:admin,treasurer']);
$router->post('/loans/{id}/reject', [LoanController::class, 'reject'], ['auth', 'role:admin,treasurer']);
$router->post('/repayments', [LoanController::class, 'repay'], ['auth', 'role:admin,treasurer']);

$router->get('/expenses', [ExpenseController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/expenses', [ExpenseController::class, 'store'], ['auth', 'role:admin,treasurer']);

$router->get('/merry-go-round', [MerryGoRoundController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/merry-go-round', [MerryGoRoundController::class, 'store'], ['auth', 'role:admin,treasurer']);
$router->post('/merry-go-round/{id}/pay', [MerryGoRoundController::class, 'pay'], ['auth', 'role:admin,treasurer']);
$router->post('/merry-go-round/{id}/skip', [MerryGoRoundController::class, 'skip'], ['auth', 'role:admin,treasurer']);

$router->get('/approvals', [ApprovalController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/approvals/policies/{action}', [ApprovalController::class, 'savePolicy'], ['auth', 'role:admin,treasurer']);
$router->post('/approvals/{id}/approve', [ApprovalController::class, 'approve'], ['auth', 'role:admin,treasurer']);
$router->post('/approvals/{id}/reject', [ApprovalController::class, 'reject'], ['auth', 'role:admin,treasurer']);

$router->get('/ledger', [LedgerController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/audit', [AuditController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/cashbook', [CashbookController::class, 'index'], ['auth', 'role:admin,treasurer']);

$router->get('/reports', [ReportsController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/reports/legacy.csv', [ReportsController::class, 'legacyCsv'], ['auth', 'role:admin,treasurer']);
$router->get('/reports/legacy.xls', [ReportsController::class, 'legacyCsv'], ['auth', 'role:admin,treasurer']);
$router->get('/reports/detailed.csv', [ReportsController::class, 'detailedCsv'], ['auth', 'role:admin,treasurer']);
$router->get('/reports/cashbook.csv', [ReportsController::class, 'cashbookCsv'], ['auth', 'role:admin,treasurer']);
$router->get('/balance-sheet', [BalanceSheetController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/compliance', [ComplianceController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/compliance', [ComplianceController::class, 'save'], ['auth', 'role:admin,treasurer']);
$router->get('/backups', [BackupController::class, 'index'], ['auth', 'owner', 'owner-console']);
$router->post('/backups/schedule', [BackupController::class, 'saveSchedule'], ['auth', 'owner', 'owner-console']);
$router->post('/backups/run', [BackupController::class, 'runNow'], ['auth', 'owner', 'owner-console']);
$router->get('/backups/status', [BackupController::class, 'status'], ['auth', 'owner', 'owner-console']);
$router->get('/documents/verify/{code}', [DocumentVerificationController::class, 'show']);

$router->get('/daraja', [DarajaController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/daraja/logs', [DarajaController::class, 'logs'], ['auth', 'role:admin,treasurer']);
$router->post('/contributions/mpesa/stk-push', [DarajaController::class, 'initiateContributionStkPush'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/c2b/register-urls', [DarajaController::class, 'registerC2BUrls'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/c2b/simulate', [DarajaController::class, 'simulateC2B'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/account-balance', [DarajaController::class, 'queryAccountBalance'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/b2c', [DarajaController::class, 'initiateB2C'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/transactions/{id}/stk-status', [DarajaController::class, 'queryStkStatus'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/transactions/{id}/status-query', [DarajaController::class, 'queryTransactionStatus'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/transactions/{id}/reversal', [DarajaController::class, 'reverseTransaction'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/reconciliation/{id}/match', [DarajaController::class, 'reconcilePayment'], ['auth', 'role:admin,treasurer']);
$router->post('/daraja/reconciliation/{id}/ignore', [DarajaController::class, 'ignorePayment'], ['auth', 'role:admin,treasurer']);

$router->get('/member-portal', [MemberPortalController::class, 'index'], ['auth', 'role:member']);
$router->get('/member-portal/contributions', [MemberPortalController::class, 'contributions'], ['auth', 'role:member']);
$router->get('/member-portal/loan', [MemberPortalController::class, 'loan'], ['auth', 'role:member']);
$router->post('/member-portal/loan/request', [MemberPortalController::class, 'requestLoan'], ['auth', 'role:member']);
$router->delete('/member-portal/loan/{id}', [MemberPortalController::class, 'deleteRejectedLoan'], ['auth', 'role:member']);
$router->get('/member-portal/statement', [MemberPortalController::class, 'statement'], ['auth', 'role:member']);
$router->get('/member-portal/pay', [MemberPortalController::class, 'pay'], ['auth', 'role:member']);
$router->post('/member-portal/pay/stk', [MemberPortalController::class, 'requestStk'], ['auth', 'role:member']);
$router->post('/member-portal/privacy-consent', [ComplianceController::class, 'acceptPrivacy'], ['auth', 'role:member']);
