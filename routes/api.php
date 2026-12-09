<?php

declare(strict_types=1);

use App\Controllers\Api\AuthApiController;
use App\Controllers\Api\AuditApiController;
use App\Controllers\Api\BalanceSheetApiController;
use App\Controllers\Api\CashbookApiController;
use App\Controllers\Api\ChamaApiController;
use App\Controllers\Api\ContributionApiController;
use App\Controllers\Api\DarajaApiController;
use App\Controllers\Api\DarajaWebhookController;
use App\Controllers\Api\DashboardApiController;
use App\Controllers\Api\LedgerApiController;
use App\Controllers\Api\LoanApiController;
use App\Controllers\Api\MemberApiController;
use App\Controllers\Api\ReportApiController;

$router->post('/api/register', [AuthApiController::class, 'register']);
$router->post('/api/login', [AuthApiController::class, 'login']);
$router->post('/api/logout', [AuthApiController::class, 'logout'], ['auth']);

$router->get('/api/dashboard', [DashboardApiController::class, 'summary'], ['auth', 'role:admin,treasurer']);

$router->get('/api/chamas', [ChamaApiController::class, 'index'], ['auth']);
$router->post('/api/chamas', [ChamaApiController::class, 'store'], ['auth']);
$router->put('/api/chamas/{id}', [ChamaApiController::class, 'update'], ['auth', 'role:admin,treasurer']);
$router->post('/api/chamas/{id}/accounting-settings', [ChamaApiController::class, 'saveAccountingSettings'], ['auth', 'role:admin,treasurer']);

$router->get('/api/members', [MemberApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/api/members/{id}/statement-report', [MemberApiController::class, 'statementReport'], ['auth', 'role:admin,treasurer']);
$router->get('/api/member-portal/statement-report', [MemberApiController::class, 'portalStatementReport'], ['auth', 'role:member']);
$router->post('/api/members', [MemberApiController::class, 'store'], ['auth', 'role:admin,treasurer']);
$router->put('/api/members/{id}', [MemberApiController::class, 'update'], ['auth', 'role:admin,treasurer']);
$router->post('/api/members/{id}/issue-reset', [MemberApiController::class, 'issueResetToken'], ['auth', 'role:admin,treasurer']);

$router->get('/api/contributions', [ContributionApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/api/contributions/member/{memberId}', [ContributionApiController::class, 'history'], ['auth', 'role:admin,treasurer']);
$router->post('/api/contributions', [ContributionApiController::class, 'store'], ['auth', 'role:admin,treasurer']);

$router->get('/api/loans', [LoanApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->post('/api/loans', [LoanApiController::class, 'store'], ['auth', 'role:admin,treasurer']);
$router->post('/api/repayments', [LoanApiController::class, 'repay'], ['auth', 'role:admin,treasurer']);

$router->get('/api/ledger', [LedgerApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/api/audit', [AuditApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/api/cashbook', [CashbookApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/api/reports/member-summary', [ReportApiController::class, 'memberSummary'], ['auth', 'role:admin,treasurer']);
$router->post('/api/reports/document-verifications', [ReportApiController::class, 'issueDocumentVerification'], ['auth']);
$router->get('/api/balance-sheet', [BalanceSheetApiController::class, 'show'], ['auth', 'role:admin,treasurer']);

$router->get('/api/daraja/transactions', [DarajaApiController::class, 'index'], ['auth', 'role:admin,treasurer']);
$router->get('/api/daraja/logs', [DarajaApiController::class, 'logs'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/contributions/stk-push', [DarajaApiController::class, 'contributionStkPush'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/c2b/register-urls', [DarajaApiController::class, 'registerC2BUrls'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/c2b/simulate', [DarajaApiController::class, 'simulateC2B'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/account-balance', [DarajaApiController::class, 'queryAccountBalance'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/b2c', [DarajaApiController::class, 'initiateB2C'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/transactions/{id}/stk-status', [DarajaApiController::class, 'queryStkStatus'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/transactions/{id}/status-query', [DarajaApiController::class, 'queryTransactionStatus'], ['auth', 'role:admin,treasurer']);
$router->post('/api/daraja/transactions/{id}/reversal', [DarajaApiController::class, 'reverseTransaction'], ['auth', 'role:admin,treasurer']);

$router->post('/api/daraja/callbacks/stk', [DarajaWebhookController::class, 'stk']);
$router->post('/api/daraja/callbacks/c2b/validation', [DarajaWebhookController::class, 'c2bValidation']);
$router->post('/api/daraja/callbacks/c2b/confirmation', [DarajaWebhookController::class, 'c2bConfirmation']);
$router->post('/api/daraja/callbacks/b2c/result', [DarajaWebhookController::class, 'b2cResult']);
$router->post('/api/daraja/callbacks/b2c/timeout', [DarajaWebhookController::class, 'b2cTimeout']);
$router->post('/api/daraja/callbacks/transaction-status/result', [DarajaWebhookController::class, 'transactionStatusResult']);
$router->post('/api/daraja/callbacks/transaction-status/timeout', [DarajaWebhookController::class, 'transactionStatusTimeout']);
$router->post('/api/daraja/callbacks/reversal/result', [DarajaWebhookController::class, 'reversalResult']);
$router->post('/api/daraja/callbacks/reversal/timeout', [DarajaWebhookController::class, 'reversalTimeout']);
$router->post('/api/daraja/callbacks/account-balance/result', [DarajaWebhookController::class, 'accountBalanceResult']);
$router->post('/api/daraja/callbacks/account-balance/timeout', [DarajaWebhookController::class, 'accountBalanceTimeout']);
