<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Chama;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\LoanInterestRateHistory;
use App\Models\Member;
use App\Models\Repayment;
use RuntimeException;

final class LoanService
{
    private IdempotencyService $idempotency;
    private ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->idempotency = new IdempotencyService();
        $this->activityLogs = new ActivityLogService();
    }

    public function record(int $chamaId, int $recordedByUserId, array $data): int
    {
        $memberId = (int) ($data['member_id'] ?? 0);
        $principalAmount = round((float) ($data['principal_amount'] ?? 0), 2);
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);
        $appliedDate = trim((string) ($data['applied_date'] ?? ''));
        $idempotencyKey = $this->resolveIdempotencyKey($data['idempotency_key'] ?? null);
        $isOpeningBalance = !empty($data['opening_balance_mode']);

        if ($memberId <= 0) {
            throw new RuntimeException('A valid member is required before recording a loan.');
        }

        if ($principalAmount <= 0) {
            throw new RuntimeException('Loan amount must be greater than zero.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        if ($appliedDate === '') {
            throw new RuntimeException('Loan date is required.');
        }

        $loanDateTime = $appliedDate . ' 12:00:00';
        $chama = (new Chama())->find($chamaId);
        $currentRate = $this->resolveInterestRate($chamaId, $appliedDate, $chama);
        $interestRate = $isOpeningBalance ? 0.0 : (float) ($data['interest_rate'] ?? $currentRate);
        $totalPayable = $isOpeningBalance
            ? (float) ($data['total_payable'] ?? $principalAmount)
            : round($principalAmount + ($principalAmount * ($interestRate / 100)), 2);
        $dueDate = $this->normalizeOptionalDate($data['due_date'] ?? null);
        $paymentMethod = $this->normalizePaymentMethod($data['payment_method'] ?? null);
        $referenceNo = $this->normalizeOptionalText($data['reference_no'] ?? null);

        return Database::transaction(function () use ($chamaId, $recordedByUserId, $data, $memberId, $principalAmount, $transactionCost, $appliedDate, $loanDateTime, $idempotencyKey, $isOpeningBalance, $interestRate, $totalPayable, $dueDate, $paymentMethod, $referenceNo): int {
            return $this->idempotency->execute(
                $chamaId,
                'loan_disbursement',
                $idempotencyKey,
                [
                    'member_id' => $memberId,
                    'principal_amount' => $principalAmount,
                    'transaction_cost' => $transactionCost,
                    'applied_date' => $appliedDate,
                    'interest_rate' => $interestRate,
                    'payment_method' => $paymentMethod,
                    'reference_no' => $referenceNo,
                    'is_opening_balance' => $isOpeningBalance ? 1 : 0,
                ],
                $recordedByUserId,
                function () use ($chamaId, $recordedByUserId, $data, $memberId, $principalAmount, $transactionCost, $appliedDate, $loanDateTime, $idempotencyKey, $isOpeningBalance, $interestRate, $totalPayable, $dueDate, $paymentMethod, $referenceNo): array {
                    $member = (new Member())->findForUpdate($memberId);

                    if ($member === null || (int) $member['chama_id'] !== $chamaId) {
                        throw new RuntimeException('The selected member does not belong to this chama.');
                    }

                    if (($member['status'] ?? '') !== 'active') {
                        throw new RuntimeException('Only active members can receive loans.');
                    }

                    $notes = trim((string) ($data['notes'] ?? ''));

                    if ($isOpeningBalance) {
                        $notes = (string) $this->combineNoteSegments($notes, 'Opening loan balance carried forward');
                    }

                    $loanId = (new Loan())->create([
                        'chama_id' => $chamaId,
                        'member_id' => $memberId,
                        'source_type' => 'admin_direct',
                        'requested_amount' => null,
                        'requested_due_date' => null,
                        'request_note' => null,
                        'decision_note' => null,
                        'requested_by_user_id' => $recordedByUserId,
                        'principal_amount' => $principalAmount,
                        'interest_rate' => $interestRate,
                        'total_payable' => $totalPayable,
                        'amount_approved' => $principalAmount,
                        'transaction_cost' => $transactionCost,
                        'payment_method' => $paymentMethod,
                        'reference_no' => $referenceNo,
                        'request_idempotency_key' => null,
                        'disbursement_idempotency_key' => $idempotencyKey,
                        'is_opening_balance' => $isOpeningBalance ? 1 : 0,
                        'status' => 'disbursed',
                        'due_date' => $dueDate,
                        'applied_at' => $loanDateTime,
                        'approved_at' => $loanDateTime,
                        'approved_by' => $recordedByUserId,
                        'notes' => $notes,
                    ]);

                    $ledgerId = null;

                    if (!$isOpeningBalance) {
                        $ledgerId = (new AccountingService())->recordTransaction([
                            'chama_id' => $chamaId,
                            'member_id' => $memberId,
                            'source_type' => 'loan_disbursement',
                            'source_id' => $loanId,
                            'entry_type' => 'debit',
                            'amount' => $principalAmount,
                            'transaction_cost' => $transactionCost,
                            'description' => 'Loan disbursement to ' . $member['full_name'],
                            'reference_code' => $referenceNo,
                            'transaction_date' => $loanDateTime,
                            'created_by' => $recordedByUserId,
                        ]);
                     } else {
                         (new AccountingService())->refreshPolicyAnchorsIfDateIsBeforeCutover(
                             $chamaId,
                             $appliedDate,
                             $recordedByUserId
                         );
                     }

                    $savingsOffsetAmount = 0.0;

                    if (!$isOpeningBalance) {
                        $savingsOffsetAmount = $this->applyMemberSavingsBalanceToLoan(
                            $chamaId,
                            $memberId,
                            $loanId,
                            $appliedDate,
                            $recordedByUserId
                        );
                    }

                    $this->activityLogs->log([
                        'chama_id' => $chamaId,
                        'user_id' => $recordedByUserId,
                        'member_id' => $memberId,
                        'category' => 'finance',
                        'action' => 'loan_recorded',
                        'subject_type' => 'loan',
                        'subject_id' => $loanId,
                        'message' => $isOpeningBalance
                            ? 'Opening loan balance recorded.'
                            : 'Loan disbursed successfully.',
                        'context' => [
                            'ledger_transaction_id' => $ledgerId,
                            'principal_amount' => $principalAmount,
                            'transaction_cost' => $transactionCost,
                            'interest_rate' => $interestRate,
                            'total_payable' => $totalPayable,
                            'savings_offset_amount' => $savingsOffsetAmount,
                            'idempotency_key' => $idempotencyKey,
                            'is_opening_balance' => $isOpeningBalance ? 1 : 0,
                        ],
                    ]);

                    (new NotificationService())->notifyMember(
                        $chamaId,
                        $memberId,
                        'approval_update',
                        'Loan disbursed',
                        'A loan of ' . format_money($principalAmount) . ' has been posted to your member account.',
                        url('member-portal/loan'),
                        'loan-disbursed-' . $loanId,
                        ['loan_id' => $loanId]
                    );

                    return [
                        'resource_type' => 'loan',
                        'resource_id' => $loanId,
                        'result' => $loanId,
                    ];
                }
            );
        });
    }

    public function requestByMember(int $chamaId, int $memberId, int $requestedByUserId, array $data): int
    {
        $requestedAmount = round((float) ($data['requested_amount'] ?? $data['principal_amount'] ?? 0), 2);
        $requestDate = trim((string) ($data['applied_date'] ?? date('Y-m-d')));
        $requestDateTime = $requestDate . ' 12:00:00';
        $requestedDueDate = $this->normalizeOptionalDate($data['requested_due_date'] ?? $data['due_date'] ?? null);
        $requestNote = trim((string) ($data['request_note'] ?? $data['notes'] ?? ''));
        $idempotencyKey = $this->resolveIdempotencyKey($data['idempotency_key'] ?? null);

        if ($requestedAmount <= 0) {
            throw new RuntimeException('Loan request amount must be greater than zero.');
        }

        return Database::transaction(function () use ($chamaId, $memberId, $requestedByUserId, $requestedAmount, $requestDate, $requestDateTime, $requestedDueDate, $requestNote, $idempotencyKey): int {
            return $this->idempotency->execute(
                $chamaId,
                'loan_request',
                $idempotencyKey,
                [
                    'member_id' => $memberId,
                    'requested_amount' => $requestedAmount,
                    'applied_date' => $requestDate,
                    'requested_due_date' => $requestedDueDate,
                    'request_note' => $requestNote,
                ],
                $requestedByUserId,
                function () use ($chamaId, $memberId, $requestedByUserId, $requestedAmount, $requestDateTime, $requestedDueDate, $requestNote, $idempotencyKey): array {
                    $member = (new Member())->findForUpdate($memberId);

                    if ($member === null || (int) $member['chama_id'] !== $chamaId) {
                        throw new RuntimeException('Your member account is not linked to this chama.');
                    }

                    if (($member['status'] ?? '') !== 'active') {
                        throw new RuntimeException('Only active members can request loans.');
                    }

                    $loanModel = new Loan();

                    if ($loanModel->pendingRequestByMember($chamaId, $memberId) !== null) {
                        throw new RuntimeException('You already have a pending loan request waiting for admin approval.');
                    }

                    $loanId = $loanModel->create([
                        'chama_id' => $chamaId,
                        'member_id' => $memberId,
                        'source_type' => 'member_request',
                        'requested_amount' => $requestedAmount,
                        'requested_due_date' => $requestedDueDate,
                        'request_note' => $requestNote !== '' ? $requestNote : null,
                        'decision_note' => null,
                        'requested_by_user_id' => $requestedByUserId,
                        'principal_amount' => 0,
                        'interest_rate' => 0,
                        'total_payable' => 0,
                        'amount_approved' => null,
                        'transaction_cost' => 0,
                        'payment_method' => null,
                        'reference_no' => null,
                        'request_idempotency_key' => $idempotencyKey,
                        'disbursement_idempotency_key' => null,
                        'is_opening_balance' => 0,
                        'status' => 'pending',
                        'due_date' => null,
                        'applied_at' => $requestDateTime,
                        'approved_at' => null,
                        'approved_by' => null,
                        'notes' => null,
                    ]);

                    $this->activityLogs->log([
                        'chama_id' => $chamaId,
                        'user_id' => $requestedByUserId,
                        'member_id' => $memberId,
                        'category' => 'finance',
                        'action' => 'loan_requested',
                        'subject_type' => 'loan',
                        'subject_id' => $loanId,
                        'message' => 'Loan request submitted successfully.',
                        'context' => [
                            'requested_amount' => $requestedAmount,
                            'request_idempotency_key' => $idempotencyKey,
                        ],
                    ]);

                    (new NotificationService())->notifyAdmins(
                        $chamaId,
                        'approval_required',
                        'New loan request',
                        $member['full_name'] . ' requested a loan of ' . format_money($requestedAmount) . '.',
                        url('loans'),
                        'loan-request-' . $loanId,
                        ['loan_id' => $loanId]
                    );

                    return [
                        'resource_type' => 'loan_request',
                        'resource_id' => $loanId,
                        'result' => $loanId,
                    ];
                }
            );
        });
    }

    public function approveRequest(int $chamaId, int $loanId, int $approvedByUserId, array $data): void
    {
        $principalAmount = round((float) ($data['amount_approved'] ?? $data['principal_amount'] ?? 0), 2);
        $approvalDate = trim((string) ($data['approval_date'] ?? date('Y-m-d')));
        $approvedAt = $approvalDate . ' 12:00:00';
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);
        $decisionNote = trim((string) ($data['decision_note'] ?? $data['notes'] ?? ''));
        $paymentMethod = $this->normalizePaymentMethod($data['payment_method'] ?? null);
        $referenceNo = $this->normalizeOptionalText($data['reference_no'] ?? null);
        $idempotencyKey = $this->resolveIdempotencyKey($data['idempotency_key'] ?? null);

        if ($principalAmount <= 0) {
            throw new RuntimeException('Approved loan amount must be greater than zero.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        Database::transaction(function () use ($chamaId, $loanId, $approvedByUserId, $data, $principalAmount, $approvalDate, $approvedAt, $transactionCost, $decisionNote, $paymentMethod, $referenceNo, $idempotencyKey): void {
            $this->idempotency->execute(
                $chamaId,
                'loan_approval',
                $idempotencyKey,
                [
                    'loan_id' => $loanId,
                    'principal_amount' => $principalAmount,
                    'approval_date' => $approvalDate,
                    'transaction_cost' => $transactionCost,
                    'decision_note' => $decisionNote,
                    'payment_method' => $paymentMethod,
                    'reference_no' => $referenceNo,
                ],
                $approvedByUserId,
                function () use ($chamaId, $loanId, $approvedByUserId, $data, $principalAmount, $approvalDate, $approvedAt, $transactionCost, $decisionNote, $paymentMethod, $referenceNo, $idempotencyKey): array {
                    $loanModel = new Loan();
                    $loan = $loanModel->findForUpdate($loanId);

                    if ($loan === null || (int) $loan['chama_id'] !== $chamaId) {
                        throw new RuntimeException('The selected loan request was not found in this chama.');
                    }

                    if (($loan['source_type'] ?? 'admin_direct') !== 'member_request') {
                        throw new RuntimeException('Only member-requested loans can be approved from this queue.');
                    }

                    if (($loan['status'] ?? '') !== 'pending') {
                        throw new RuntimeException('Only pending loan requests can be approved.');
                    }

                    $member = (new Member())->findForUpdate((int) $loan['member_id']);

                    if ($member === null || ($member['status'] ?? '') !== 'active') {
                        throw new RuntimeException('Only active members can receive approved loans.');
                    }

                    $chama = (new Chama())->find($chamaId);
                    $interestRate = (float) ($data['interest_rate'] ?? $this->resolveInterestRate($chamaId, $approvalDate, $chama));
                    $totalPayable = round($principalAmount + ($principalAmount * ($interestRate / 100)), 2);
                    $approvedDueDate = $this->normalizeOptionalDate($data['due_date'] ?? ($loan['requested_due_date'] ?? $loan['due_date'] ?? null));

                    $loanModel->approveRequest($loanId, [
                        'principal_amount' => $principalAmount,
                        'interest_rate' => $interestRate,
                        'total_payable' => $totalPayable,
                        'amount_approved' => $principalAmount,
                        'transaction_cost' => $transactionCost,
                        'payment_method' => $paymentMethod,
                        'reference_no' => $referenceNo,
                        'disbursement_idempotency_key' => $idempotencyKey,
                        'status' => 'disbursed',
                        'due_date' => $approvedDueDate,
                        'approved_at' => $approvedAt,
                        'approved_by' => $approvedByUserId,
                        'decision_note' => $decisionNote !== '' ? $decisionNote : null,
                    ]);

                    $ledgerId = (new AccountingService())->recordTransaction([
                        'chama_id' => $chamaId,
                        'member_id' => (int) $member['id'],
                        'source_type' => 'loan_disbursement',
                        'source_id' => $loanId,
                        'entry_type' => 'debit',
                        'amount' => $principalAmount,
                        'transaction_cost' => $transactionCost,
                        'description' => 'Loan disbursement to ' . $member['full_name'] . ' (member request approved)',
                        'reference_code' => $referenceNo,
                        'transaction_date' => $approvedAt,
                        'created_by' => $approvedByUserId,
                    ]);

                    $savingsOffsetAmount = $this->applyMemberSavingsBalanceToLoan(
                        $chamaId,
                        (int) $member['id'],
                        $loanId,
                        $approvalDate,
                        $approvedByUserId
                    );

                    $this->activityLogs->log([
                        'chama_id' => $chamaId,
                        'user_id' => $approvedByUserId,
                        'member_id' => (int) $member['id'],
                        'category' => 'finance',
                        'action' => 'loan_approved',
                        'subject_type' => 'loan',
                        'subject_id' => $loanId,
                        'message' => 'Loan request approved and disbursed successfully.',
                        'context' => [
                            'ledger_transaction_id' => $ledgerId,
                            'principal_amount' => $principalAmount,
                            'transaction_cost' => $transactionCost,
                            'interest_rate' => $interestRate,
                            'total_payable' => $totalPayable,
                            'savings_offset_amount' => $savingsOffsetAmount,
                            'idempotency_key' => $idempotencyKey,
                        ],
                    ]);

                    (new NotificationService())->notifyMember(
                        $chamaId,
                        (int) $member['id'],
                        'approval_update',
                        'Loan request approved',
                        'Your loan request was approved for ' . format_money($principalAmount) . '.',
                        url('member-portal/loan'),
                        'loan-approved-' . $loanId,
                        ['loan_id' => $loanId]
                    );

                    return [
                        'resource_type' => 'loan',
                        'resource_id' => $loanId,
                        'result' => $loanId,
                    ];
                }
            );
        });
    }

    public function rejectRequest(int $chamaId, int $loanId, int $approvedByUserId, string $reason): void
    {
        Database::transaction(function () use ($chamaId, $loanId, $approvedByUserId, $reason): void {
            $loanModel = new Loan();
            $loan = $loanModel->findForUpdate($loanId);

            if ($loan === null || (int) $loan['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected loan request was not found in this chama.');
            }

            if (($loan['source_type'] ?? 'admin_direct') !== 'member_request') {
                throw new RuntimeException('Only member-requested loans can be rejected from this queue.');
            }

            if (($loan['status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending loan requests can be rejected.');
            }

            $loanModel->rejectRequest($loanId, [
                'status' => 'rejected',
                'approved_at' => date('Y-m-d H:i:s'),
                'approved_by' => $approvedByUserId,
                'decision_note' => trim($reason) !== '' ? trim($reason) : null,
            ]);

            $this->activityLogs->log([
                'chama_id' => $chamaId,
                'user_id' => $approvedByUserId,
                'member_id' => (int) ($loan['member_id'] ?? 0),
                'category' => 'finance',
                'action' => 'loan_rejected',
                'subject_type' => 'loan',
                'subject_id' => $loanId,
                'message' => 'Loan request rejected.',
                'context' => [
                    'reason' => trim($reason) !== '' ? trim($reason) : null,
                ],
            ]);

            (new NotificationService())->notifyMember(
                $chamaId,
                (int) ($loan['member_id'] ?? 0),
                'approval_update',
                'Loan request rejected',
                trim($reason) !== '' ? trim($reason) : 'Your loan request was not approved.',
                url('member-portal/loan'),
                'loan-rejected-' . $loanId,
                ['loan_id' => $loanId]
            );
        });
    }

    private function applyMemberSavingsBalanceToLoan(
        int $chamaId,
        int $memberId,
        int $loanId,
        string $paymentDate,
        int $recordedByUserId
    ): float {
        $loanModel = new Loan();
        $contributionModel = new Contribution();
        $repaymentModel = new Repayment();
        $remainingOutstanding = $loanModel->outstandingBalanceByLoan($loanId);
        $appliedAmount = 0.0;

        if ($remainingOutstanding <= 0.009) {
            return 0.0;
        }

        foreach ($contributionModel->savingsBucketsByMemberForUpdate($chamaId, $memberId) as $contribution) {
            if ($remainingOutstanding <= 0.009) {
                break;
            }

            $availableSavings = round((float) ($contribution['savings_applied_amount'] ?? 0), 2);

            if ($availableSavings <= 0.009) {
                continue;
            }

            $allocation = round(min($availableSavings, $remainingOutstanding), 2);

            if ($allocation <= 0.009) {
                continue;
            }

            $contributionModel->updateAllocationSummary(
                (int) $contribution['id'],
                round((float) ($contribution['due_covered_amount'] ?? 0), 2),
                round((float) ($contribution['loan_applied_amount'] ?? 0) + $allocation, 2),
                round($availableSavings - $allocation, 2)
            );

            $repaymentModel->create([
                'loan_id' => $loanId,
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'amount' => $allocation,
                'transaction_cost' => 0,
                'ledger_posted' => 0,
                'source_type' => 'contribution',
                'source_id' => (int) $contribution['id'],
                'payment_date' => $paymentDate,
                'payment_method' => (string) ($contribution['payment_method'] ?? 'cash'),
                'reference_no' => $contribution['reference_no'] ?? null,
                'notes' => Repayment::LOAN_DISBURSEMENT_SAVINGS_OFFSET_NOTE_PREFIX . ' for loan #' . $loanId,
                'recorded_by' => $recordedByUserId,
            ]);

            $appliedAmount = round($appliedAmount + $allocation, 2);
            $remainingOutstanding = round($remainingOutstanding - $allocation, 2);
        }

        if ($loanModel->outstandingBalanceByLoan($loanId) <= 0.009) {
            $loanModel->updateStatus($loanId, 'closed');
        }

        return $appliedAmount;
    }

    private function resolveInterestRate(int $chamaId, string $date, ?array $chama): float
    {
        $history = (new LoanInterestRateHistory())->latestForDate($chamaId, $date);

        if ($history !== null) {
            return (float) $history['rate_percent'];
        }

        return (float) ($chama['loan_interest_rate'] ?? 10);
    }

    private function combineNoteSegments(string ...$parts): ?string
    {
        $normalized = array_values(array_filter(array_map(
            static fn (string $part): string => trim($part),
            $parts
        ), static fn (string $part): bool => $part !== ''));

        if ($normalized === []) {
            return null;
        }

        return implode('. ', $normalized);
    }

    private function normalizeOptionalDate(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized !== '' ? $normalized : null;
    }

    private function normalizeOptionalText(mixed $value): ?string
    {
        $normalized = trim((string) ($value ?? ''));

        return $normalized !== '' ? $normalized : null;
    }

    private function normalizePaymentMethod(mixed $value): ?string
    {
        $normalized = strtolower(trim((string) ($value ?? '')));

        if ($normalized === '') {
            return null;
        }

        if (!in_array($normalized, ['cash', 'mpesa', 'bank', 'cheque'], true)) {
            throw new RuntimeException('The selected loan disbursement method is invalid.');
        }

        return $normalized;
    }

    private function resolveIdempotencyKey(mixed $value): string
    {
        $key = trim((string) ($value ?? ''));

        if ($key !== '') {
            return $key;
        }

        return function_exists('generate_idempotency_key')
            ? generate_idempotency_key()
            : bin2hex(random_bytes(18));
    }
}
