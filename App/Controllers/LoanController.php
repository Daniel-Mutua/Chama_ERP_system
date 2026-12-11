<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Loan;
use App\Models\LoanInterestRateHistory;
use App\Models\Member;
use App\Services\AccountSecurityService;
use App\Services\ApprovalService;
use App\Services\LoanService;
use App\Services\MonthlyDueService;
use App\Services\NotificationService;
use App\Services\RepaymentService;
use RuntimeException;

final class LoanController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before viewing loans.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $selectedMemberId = $request->input('member_id');
        $status = trim((string) $request->input('status', ''));
        $memberId = $selectedMemberId !== null && $selectedMemberId !== '' ? (int) $selectedMemberId : null;
        $loanModel = new Loan();
        $allLoans = $loanModel->listByChama((int) $chama['id']);

        $this->view('loans/index', [
            'pageTitle' => 'Loans',
            'chama' => $chama,
            'members' => (new Member())->listByChama((int) $chama['id']),
            'allLoans' => $allLoans,
            'pendingLoans' => $loanModel->listPendingByChama((int) $chama['id']),
            'loans' => $loanModel->listByChama((int) $chama['id'], $memberId, $status !== '' ? $status : null),
            'selectedMemberId' => $memberId,
            'selectedStatus' => $status,
            'rateHistory' => (new LoanInterestRateHistory())->listByChama((int) $chama['id']),
            'summary' => [
                'loan_count' => $loanModel->countByChama((int) $chama['id']),
                'principal_outstanding' => $loanModel->principalOutstandingByChama((int) $chama['id']),
                'total_required' => $loanModel->outstandingBalanceByChama((int) $chama['id']),
                'interest_outstanding' => $loanModel->interestOutstandingByChama((int) $chama['id']),
                'active_loans' => $loanModel->countActiveByChama((int) $chama['id']),
                'pending_requests' => $loanModel->countPendingByChama((int) $chama['id']),
                'outstanding_balance' => $loanModel->outstandingBalanceByChama((int) $chama['id']),
            ],
        ]);
    }

    public function store(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before recording loans.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'member_id',
            'principal_amount',
            'transaction_cost',
            'interest_rate',
            'applied_date',
            'due_date',
            'disbursement_method',
            'disbursement_reference_no',
            'notes',
            'idempotency_key',
        ]);
        $adminPassword = (string) $request->input('admin_password', '');

        $errors = Validator::validate($payload + ['admin_password' => $adminPassword], [
            'member_id' => 'required|numeric',
            'principal_amount' => 'required|numeric',
            'transaction_cost' => 'numeric',
            'interest_rate' => 'required|numeric',
            'applied_date' => 'required|date',
            'disbursement_method' => 'required|in:cash,mpesa,bank,cheque',
            'admin_password' => 'required',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/loans');
        }

        try {
            (new AccountSecurityService())->verifyCurrentPassword(
                (int) Auth::id(),
                $adminPassword,
                'The admin password you entered is incorrect.'
            );

            (new LoanService())->record((int) $chama['id'], (int) Auth::id(), [
                'member_id' => $payload['member_id'],
                'principal_amount' => $payload['principal_amount'],
                'transaction_cost' => $payload['transaction_cost'],
                'interest_rate' => $payload['interest_rate'],
                'applied_date' => $payload['applied_date'],
                'due_date' => $payload['due_date'],
                'payment_method' => $payload['disbursement_method'],
                'reference_no' => $payload['disbursement_reference_no'],
                'notes' => $payload['notes'],
                'idempotency_key' => $payload['idempotency_key'] ?? null,
            ]);
            Session::flash('success', 'Direct admin loan disbursed successfully.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/loans');
    }

    public function approve(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before reviewing loan requests.');
            $this->redirect('/chama');
        }

        $payload = [
            'amount_approved' => $request->input('amount_approved', $request->input('principal_amount')),
            'transaction_cost' => $request->input('transaction_cost'),
            'interest_rate' => $request->input('interest_rate'),
            'approval_date' => $request->input('approval_date'),
            'due_date' => $request->input('due_date'),
            'approval_payment_method' => $request->input('approval_payment_method', 'mpesa'),
            'approval_reference_no' => $request->input('approval_reference_no'),
            'decision_note' => $request->input('decision_note', $request->input('notes')),
            'idempotency_key' => $request->input('idempotency_key'),
        ];

        $errors = Validator::validate($payload, [
            'amount_approved' => 'required|numeric',
            'transaction_cost' => 'numeric',
            'interest_rate' => 'required|numeric',
            'approval_date' => 'required|date',
            'due_date' => 'date',
            'approval_payment_method' => 'required|in:cash,mpesa,bank,cheque',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/loans');
        }

        $password = (string) ($request->input('admin_password') ?? $request->input('password', ''));

        try {
            (new AccountSecurityService())->verifyCurrentPassword(
                (int) Auth::id(),
                $password,
                'The admin password you entered is incorrect.'
            );
        } catch (RuntimeException $exception) {
            Session::flash('error', 'The admin password you entered is incorrect.');
            Session::flashInput($payload);
            $this->redirect('/loans');
        }

        try {
            $loanId = (int) $request->route('id');
            $approvalPayload = [
                'amount_approved' => $payload['amount_approved'],
                'transaction_cost' => $payload['transaction_cost'],
                'interest_rate' => $payload['interest_rate'],
                'approval_date' => $payload['approval_date'],
                'due_date' => $payload['due_date'],
                'payment_method' => $payload['approval_payment_method'],
                'reference_no' => $payload['approval_reference_no'],
                'decision_note' => $payload['decision_note'],
                'idempotency_key' => $payload['idempotency_key'] ?? null,
            ];
            $approvalService = new ApprovalService();
            $approvalResult = null;

            if ($approvalService->needsApproval((int) $chama['id'], 'loan_approval', (float) $payload['amount_approved'])) {
                $approvalResult = $approvalService->request(
                    (int) $chama['id'],
                    'loan_approval',
                    'loan',
                    $loanId,
                    (float) $payload['amount_approved'],
                    [
                        'loan_id' => $loanId,
                        'approval_payload' => $approvalPayload,
                    ],
                    (int) Auth::id(),
                    'Approved loan request pending multi-approval threshold'
                );

                if (!$approvalResult['ready']) {
                    (new NotificationService())->notifyAdmins(
                        (int) $chama['id'],
                        'approval_required',
                        'Loan approval needs another official',
                        'A loan approval for ' . format_money((float) $payload['amount_approved']) . ' is waiting for another approval.',
                        url('approvals'),
                        'loan-approval-' . $loanId,
                        ['approval_request_id' => (int) $approvalResult['request']['id']]
                    );
                    Session::flash('success', 'Loan approval captured. It will disburse after the required officials approve it.');
                    $this->redirect('/loans');
                }
            }

            (new LoanService())->approveRequest((int) $chama['id'], $loanId, (int) Auth::id(), $approvalPayload);

            if ($approvalResult !== null && isset($approvalResult['request']['id'])) {
                $approvalService->markExecuted((int) $approvalResult['request']['id'], (int) Auth::id());
            }

            Session::flash('success', 'Loan request approved and disbursed successfully.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/loans');
    }

    public function reject(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before reviewing loan requests.');
            $this->redirect('/chama');
        }

        $payload = [
            'decision_note' => $request->input('decision_note', $request->input('notes')),
        ];
        $errors = Validator::validate($payload, [
            'decision_note' => 'required|min:3',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/loans');
        }

        try {
            (new LoanService())->rejectRequest((int) $chama['id'], (int) $request->route('id'), (int) Auth::id(), (string) $payload['decision_note']);
            Session::flash('success', 'Loan request rejected successfully.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/loans');
    }

    public function repay(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before recording repayments.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'loan_id',
            'amount',
            'transaction_cost',
            'payment_date',
            'payment_method',
            'reference_no',
            'notes',
            'idempotency_key',
        ]);

        $errors = Validator::validate($payload, [
            'loan_id' => 'required|numeric',
            'amount' => 'required|numeric',
            'transaction_cost' => 'numeric',
            'payment_date' => 'required|date',
            'payment_method' => 'required|in:cash,mpesa,bank,cheque',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/loans');
        }

        try {
            (new RepaymentService())->record((int) $chama['id'], (int) Auth::id(), $payload);
            Session::flash('success', 'Repayment recorded successfully.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/loans');
    }
}
