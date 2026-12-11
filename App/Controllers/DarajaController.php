<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\DarajaCallbackLog;
use App\Models\DarajaTransaction;
use App\Models\Member;
use App\Services\AccountSecurityService;
use App\Services\DarajaService;
use RuntimeException;

final class DarajaController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        $this->view('daraja/index', [
            'pageTitle' => 'Daraja M-Pesa',
            'chama' => $chama,
            'members' => $chama !== null ? (new Member())->listByChama((int) $chama['id']) : [],
            'transactions' => (new DarajaService())->listTransactions($chama['id'] ?? null, 20),
            'unmatchedTransactions' => $chama !== null ? (new DarajaService())->listUnmatchedTransactions((int) $chama['id'], 20) : [],
            'daraja' => (new DarajaService())->configSummary(),
        ]);
    }

    public function logs(Request $request): void
    {
        $chama = Auth::activeChama();
        $chamaId = $chama['id'] ?? null;
        $filters = [
            'status' => trim((string) ($request->input('status') ?? '')),
            'operation' => trim((string) ($request->input('operation') ?? '')),
            'event_type' => trim((string) ($request->input('event_type') ?? '')),
            'processed' => (string) ($request->input('processed') ?? ''),
            'search' => trim((string) ($request->input('search') ?? '')),
        ];
        $transactionModel = new DarajaTransaction();
        $callbackModel = new DarajaCallbackLog();

        $this->view('daraja/logs', [
            'pageTitle' => 'Daraja Logs',
            'chama' => $chama,
            'daraja' => (new DarajaService())->configSummary(),
            'filters' => $filters,
            'statusCounts' => $transactionModel->statusCounts($chamaId !== null ? (int) $chamaId : null),
            'transactions' => $transactionModel->searchLogs($chamaId !== null ? (int) $chamaId : null, $filters, 60),
            'callbacks' => $callbackModel->listForLogs($chamaId !== null ? (int) $chamaId : null, $filters, 80),
            'callbackCount' => $callbackModel->countForLogs($chamaId !== null ? (int) $chamaId : null, $filters['event_type'] !== '' ? $filters['event_type'] : null),
            'operationOptions' => $this->operationOptions(),
            'eventTypeOptions' => $this->eventTypeOptions(),
        ]);
    }

    public function initiateContributionStkPush(Request $request): never
    {
        $this->verifyCsrf();

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create or select a chama before sending an M-Pesa STK push.');
            $this->redirect('/chama');
        }

        try {
            (new AccountSecurityService())->verifyCurrentPassword(
                (int) Auth::id(),
                (string) $request->input('admin_password', ''),
                'The admin password you entered is incorrect.'
            );

            $transaction = (new DarajaService())->initiateContributionStkPush((int) $chama['id'], (int) Auth::id(), $request->only([
                'member_id',
                'amount',
                'contribution_date',
                'schedule_type',
                'period_start',
                'period_end',
                'phone_number',
                'reference_no',
                'notes',
                'idempotency_key',
            ]));

            Session::flash('success', 'STK push sent successfully. CheckoutRequestID: ' . ($transaction['checkout_request_id'] ?? 'pending'));
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($this->safeFlashInput($request));
        }

        $this->redirect('/contributions');
    }

    public function registerC2BUrls(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->registerC2BUrls($chama['id'] ?? null, (int) Auth::id());
            Session::flash('success', 'Daraja C2B URLs registration request submitted.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/daraja');
    }

    public function simulateC2B(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->simulateC2B($chama['id'] ?? null, (int) Auth::id(), $request->only([
                'member_id',
                'amount',
                'phone_number',
                'bill_ref_number',
            ]));
            Session::flash('success', 'Daraja C2B simulation request submitted.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($this->safeFlashInput($request));
        }

        $this->redirect('/daraja');
    }

    public function queryAccountBalance(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->queryAccountBalance($chama['id'] ?? null, (int) Auth::id());
            Session::flash('success', 'Account balance query submitted to Daraja.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/daraja');
    }

    public function initiateB2C(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->initiateB2C($chama['id'] ?? null, (int) Auth::id(), $request->only([
                'amount',
                'phone_number',
                'account_reference',
                'remarks',
                'occasion',
                'command_id',
            ]));
            Session::flash('success', 'B2C payout request submitted to Daraja.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($this->safeFlashInput($request));
        }

        $this->redirect('/daraja');
    }

    public function queryStkStatus(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->queryStkStatus((int) $request->route('id'), $chama['id'] ?? null);
            Session::flash('success', 'STK status query submitted.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/daraja');
    }

    public function queryTransactionStatus(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->queryTransactionStatus((int) $request->route('id'), $chama['id'] ?? null, (int) Auth::id());
            Session::flash('success', 'Transaction status query submitted.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/daraja');
    }

    public function reverseTransaction(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        try {
            (new DarajaService())->requestReversal((int) $request->route('id'), $chama['id'] ?? null, (int) Auth::id());
            Session::flash('success', 'Reversal request submitted to Daraja.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/daraja');
    }

    public function reconcilePayment(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create or select a chama before reconciling M-Pesa payments.');
            $this->redirect('/daraja');
        }

        try {
            (new DarajaService())->reconcileContributionPayment(
                (int) $chama['id'],
                (int) $request->route('id'),
                (int) $request->input('member_id'),
                (int) Auth::id(),
                $request->only([
                    'contribution_date',
                    'schedule_type',
                    'period_start',
                    'period_end',
                    'notes',
                    'reconciliation_note',
                ])
            );
            Session::flash('success', 'M-Pesa payment matched and posted as a contribution.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($request->all());
        }

        $this->redirect('/daraja');
    }

    public function ignorePayment(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create or select a chama before reconciling M-Pesa payments.');
            $this->redirect('/daraja');
        }

        try {
            (new DarajaService())->ignoreUnmatchedPayment(
                (int) $chama['id'],
                (int) $request->route('id'),
                (int) Auth::id(),
                (string) $request->input('reconciliation_note', '')
            );
            Session::flash('success', 'M-Pesa payment ignored from the reconciliation queue.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($request->all());
        }

        $this->redirect('/daraja');
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }
    }

    private function safeFlashInput(Request $request): array
    {
        $input = $request->all();
        unset($input['admin_password'], $input['password'], $input['current_password'], $input['password_confirmation']);

        return $input;
    }

    private function operationOptions(): array
    {
        return [
            'stk_push' => 'STK push',
            'c2b_register_urls' => 'Register C2B URLs',
            'c2b_simulate' => 'C2B simulation',
            'c2b_confirmation' => 'C2B confirmation',
            'b2c_payment_request' => 'B2C payout',
            'account_balance_query' => 'Account balance',
            'transaction_status_query' => 'Transaction status query',
            'reversal_request' => 'Reversal request',
        ];
    }

    private function eventTypeOptions(): array
    {
        return [
            'stk_callback' => 'STK callback',
            'c2b_validation' => 'C2B validation',
            'c2b_confirmation' => 'C2B confirmation',
            'b2c_result' => 'B2C result',
            'b2c_timeout' => 'B2C timeout',
            'transaction_status_result' => 'Transaction status result',
            'transaction_status_timeout' => 'Transaction status timeout',
            'reversal_result' => 'Reversal result',
            'reversal_timeout' => 'Reversal timeout',
            'account_balance_result' => 'Account balance result',
            'account_balance_timeout' => 'Account balance timeout',
        ];
    }
}
