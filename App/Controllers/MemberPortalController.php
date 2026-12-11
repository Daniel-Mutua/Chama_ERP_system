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
use App\Models\Contribution;
use App\Models\DarajaTransaction;
use App\Models\Loan;
use App\Models\Transaction;
use App\Services\ComplianceService;
use App\Services\DarajaService;
use App\Services\LoanService;
use App\Services\MonthlyDueService;
use App\Services\ReportService;
use RuntimeException;

final class MemberPortalController extends Controller
{
    public function index(Request $request): void
    {
        $context = $this->resolveContext();
        $contributions = (new Contribution())->historyByMember($context['chamaId'], $context['memberId']);
        $transactions = array_slice((new Transaction())->listByChama($context['chamaId'], $context['memberId']), 0, 6);
        $loans = (new Loan())->listByChama($context['chamaId'], $context['memberId']);

        $this->view('member-portal/index', [
            'pageTitle' => 'My Dashboard',
            'chama' => $context['chama'],
            'member' => $context['member'],
            'snapshot' => $context['snapshot'],
            'dueBanner' => $context['dueBanner'],
            'recentContributions' => array_slice($contributions, 0, 6),
            'recentTransactions' => $transactions,
            'recentPaymentRequests' => (new DarajaTransaction())->listByMember($context['chamaId'], $context['memberId'], 5),
            'openLoans' => array_values(array_filter($loans, static fn (array $loan): bool => (float) ($loan['outstanding_balance'] ?? 0) > 0)),
            'payDefaults' => $this->payDefaults($context['chama'], $context['snapshot']),
            'privacy' => $context['privacy'],
        ]);
    }

    public function contributions(Request $request): void
    {
        $context = $this->resolveContext();
        $contributions = (new Contribution())->historyByMember($context['chamaId'], $context['memberId']);

        $this->view('member-portal/contributions', [
            'pageTitle' => 'My Contributions',
            'chama' => $context['chama'],
            'member' => $context['member'],
            'snapshot' => $context['snapshot'],
            'dueBanner' => $context['dueBanner'],
            'contributions' => $contributions,
            'summary' => [
                'total_paid_in' => array_sum(array_map(static fn (array $row): float => (float) $row['amount'], $contributions)),
                'charges_covered' => array_sum(array_map(
                    static fn (array $row): float => (float) ($row['due_covered_amount'] ?? 0) + (float) ($row['registration_fee_applied_amount'] ?? 0),
                    $contributions
                )),
                'registration_fee_applied' => array_sum(array_map(static fn (array $row): float => (float) ($row['registration_fee_applied_amount'] ?? 0), $contributions)),
                'loan_applied' => array_sum(array_map(static fn (array $row): float => (float) ($row['loan_applied_amount'] ?? 0), $contributions)),
                'savings_applied' => array_sum(array_map(static fn (array $row): float => (float) ($row['savings_applied_amount'] ?? 0), $contributions)),
            ],
        ]);
    }

    public function loan(Request $request): void
    {
        $context = $this->resolveContext();
        $loans = (new Loan())->listByChama($context['chamaId'], $context['memberId']);
        $liveLoans = array_values(array_filter(
            $loans,
            static fn (array $loan): bool => in_array((string) ($loan['status'] ?? ''), ['approved', 'disbursed', 'closed'], true)
        ));
        $pendingLoans = array_values(array_filter(
            $loans,
            static fn (array $loan): bool => (string) ($loan['source_type'] ?? 'admin_direct') === 'member_request'
                && (string) ($loan['status'] ?? '') === 'pending'
        ));

        $this->view('member-portal/loan', [
            'pageTitle' => 'My Loans & Requests',
            'chama' => $context['chama'],
            'member' => $context['member'],
            'snapshot' => $context['snapshot'],
            'dueBanner' => $context['dueBanner'],
            'loans' => $loans,
            'pendingLoans' => $pendingLoans,
            'summary' => [
                'active_loans' => count(array_filter($liveLoans, static fn (array $loan): bool => (float) ($loan['outstanding_balance'] ?? 0) > 0)),
                'pending_requests' => count($pendingLoans),
                'total_required' => array_sum(array_map(static fn (array $loan): float => (float) ($loan['total_payable'] ?? 0), $liveLoans)),
                'total_repaid' => array_sum(array_map(static fn (array $loan): float => (float) ($loan['total_repaid'] ?? 0), $liveLoans)),
                'outstanding_balance' => array_sum(array_map(static fn (array $loan): float => (float) ($loan['outstanding_balance'] ?? 0), $liveLoans)),
            ],
        ]);
    }

    public function statement(Request $request): void
    {
        $context = $this->resolveContext();
        $reportService = new ReportService();
        $rows = $reportService->memberStatement($context['chamaId'], $context['memberId']);
        $statementExportFilters = $reportService->memberStatementFilters($context['chamaId'], $context['memberId']);

        $this->view('member-portal/statement', [
            'pageTitle' => 'My Statement',
            'chama' => $context['chama'],
            'member' => $context['member'],
            'snapshot' => $context['snapshot'],
            'dueBanner' => $context['dueBanner'],
            'statementRows' => $rows,
            'statementExportFilters' => $statementExportFilters,
            'summary' => [
                'paid_in' => array_sum(array_map(static fn (array $row): float => (float) ($row['paid_in'] ?? 0), $rows)),
                'paid_out' => array_sum(array_map(static fn (array $row): float => (float) ($row['paid_out'] ?? 0), $rows)),
                'interest' => array_sum(array_map(static fn (array $row): float => (float) ($row['interest'] ?? 0), $rows)),
                'entries' => count($rows),
            ],
        ]);
    }

    public function pay(Request $request): void
    {
        $context = $this->resolveContext();

        $this->view('member-portal/pay', [
            'pageTitle' => 'Pay with M-Pesa',
            'chama' => $context['chama'],
            'member' => $context['member'],
            'snapshot' => $context['snapshot'],
            'dueBanner' => $context['dueBanner'],
            'payDefaults' => $this->payDefaults($context['chama'], $context['snapshot']),
            'daraja' => (new DarajaService())->configSummary(),
            'recentPaymentRequests' => (new DarajaTransaction())->listByMember($context['chamaId'], $context['memberId'], 8),
        ]);
    }

    public function requestStk(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $context = $this->resolveContext();
        $payload = $request->only(['amount', 'phone_number', 'schedule_type', 'notes']);
        $payload['idempotency_key'] = $request->input('idempotency_key');
        $errors = Validator::validate($payload, [
            'amount' => 'required|numeric',
            'schedule_type' => 'required|in:monthly,adhoc',
        ]);

        if ((float) ($payload['amount'] ?? 0) <= 0) {
            $errors['amount'][] = 'Amount must be greater than zero.';
        }

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);
            $this->redirect('/member-portal/pay');
        }

        $period = $this->schedulePeriod((string) $payload['schedule_type']);

        try {
            $transaction = (new DarajaService())->initiateContributionStkPush($context['chamaId'], (int) Auth::id(), [
                'member_id' => $context['memberId'],
                'amount' => $payload['amount'],
                'contribution_date' => date('Y-m-d'),
                'schedule_type' => $payload['schedule_type'],
                'period_start' => $period['start'],
                'period_end' => $period['end'],
                'phone_number' => trim((string) ($payload['phone_number'] ?? '')),
                'reference_no' => null,
                'notes' => trim((string) ($payload['notes'] ?? '')) ?: 'Member portal payment request',
                'idempotency_key' => $payload['idempotency_key'] ?? null,
            ]);

            Session::flash('success', 'M-Pesa prompt sent. CheckoutRequestID: ' . ($transaction['checkout_request_id'] ?? 'pending'));
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/member-portal/pay');
    }

    public function requestLoan(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $context = $this->resolveContext();
        $payload = [
            'requested_amount' => $request->input('requested_amount', $request->input('principal_amount')),
            'requested_due_date' => $request->input('requested_due_date', $request->input('due_date')),
            'request_note' => $request->input('request_note', $request->input('notes')),
            'idempotency_key' => $request->input('idempotency_key'),
        ];
        $errors = Validator::validate($payload, [
            'requested_amount' => 'required|numeric',
            'requested_due_date' => 'date',
        ]);

        if ((float) ($payload['requested_amount'] ?? 0) <= 0) {
            $errors['requested_amount'][] = 'Loan request amount must be greater than zero.';
        }

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);
            $this->redirect('/member-portal/loan');
        }

        try {
            (new LoanService())->requestByMember(
                $context['chamaId'],
                $context['memberId'],
                (int) Auth::id(),
                [
                    'requested_amount' => $payload['requested_amount'],
                    'requested_due_date' => $payload['requested_due_date'] ?? null,
                    'request_note' => $payload['request_note'] ?? null,
                    'idempotency_key' => $payload['idempotency_key'] ?? null,
                ]
            );

            Session::flash('success', 'Loan request sent successfully. It is now waiting for admin approval.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/member-portal/loan');
    }

    public function deleteRejectedLoan(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $context = $this->resolveContext();
        $loan = (new Loan())->find((int) $request->route('id'));

        if ($loan === null || (int) ($loan['chama_id'] ?? 0) !== $context['chamaId'] || (int) ($loan['member_id'] ?? 0) !== $context['memberId']) {
            Session::flash('error', 'The selected loan request was not found in your portal.');
            $this->redirect('/member-portal/loan');
        }

        if (($loan['source_type'] ?? 'admin_direct') !== 'member_request' || ($loan['status'] ?? '') !== 'rejected') {
            Session::flash('error', 'Only rejected loan requests can be deleted from your portal.');
            $this->redirect('/member-portal/loan');
        }

        if ((new Loan())->hasRepayments((int) $loan['id'])) {
            Session::flash('error', 'This loan request cannot be deleted because it already has repayment activity.');
            $this->redirect('/member-portal/loan');
        }

        if ((new Loan())->hasLedgerActivity((int) $loan['id'])) {
            Session::flash('error', 'This loan request cannot be deleted because it is linked to a posted ledger transaction.');
            $this->redirect('/member-portal/loan');
        }

        (new Loan())->delete((int) $loan['id']);
        Session::flash('success', 'Rejected loan request removed from your portal.');

        $this->redirect('/member-portal/loan');
    }

    private function resolveContext(): array
    {
        $member = Auth::member();
        $chama = Auth::activeChama();

        if ($member === null || $chama === null) {
            Session::flash('error', 'Your member portal is not available until you are linked to an active chama account.');
            $this->redirect('/login');
        }

        $monthlyDueService = new MonthlyDueService();
        $today = date('Y-m-d');
        $monthlyDueService->ensureDuesThrough((int) $chama['id'], $today);

        return [
            'member' => $member,
            'memberId' => (int) $member['id'],
            'chama' => $chama,
            'chamaId' => (int) $chama['id'],
            'dueBanner' => $monthlyDueService->currentMonthBanner((int) $chama['id'], (int) $member['id'], $today),
            'privacy' => [
                'dashboard' => (new ComplianceService())->dashboard((int) $chama['id']),
                'requires_consent' => (new ComplianceService())->consentRequiredForMember((int) $chama['id'], $member),
            ],
            'snapshot' => (new ReportService())->memberSummary((int) $chama['id'], (int) $member['id']) ?? [
                'id' => (int) $member['id'],
                'full_name' => $member['full_name'],
                'status' => $member['status'],
                'savings_balance' => 0.0,
                'monthly_due_outstanding_amount' => 0.0,
                'registration_fee_outstanding_amount' => 0.0,
                'registration_fee_paid_amount' => 0.0,
                'due_outstanding_amount' => 0.0,
                'loan_outstanding_amount' => 0.0,
                'total_required_amount' => 0.0,
                'net_member_position' => 0.0,
            ],
        ];
    }

    private function payDefaults(array $chama, array $snapshot): array
    {
        $defaultContribution = max((float) ($chama['default_contribution_amount'] ?? 0), 140.0);
        $loanOutstanding = (float) ($snapshot['loan_outstanding_amount'] ?? 0);

        return [
            'monthly_amount' => (float) ($snapshot['due_outstanding_amount'] ?? 0) > 0
                ? (float) $snapshot['due_outstanding_amount']
                : $defaultContribution,
            'loan_amount' => $loanOutstanding > 0
                ? min($loanOutstanding, max($defaultContribution, 140.0))
                : $defaultContribution,
            'custom_amount' => $defaultContribution,
        ];
    }

    private function schedulePeriod(string $scheduleType): array
    {
        if ($scheduleType !== 'monthly') {
            return ['start' => null, 'end' => null];
        }

        return [
            'start' => date('Y-m-01'),
            'end' => date('Y-m-t'),
        ];
    }
}
