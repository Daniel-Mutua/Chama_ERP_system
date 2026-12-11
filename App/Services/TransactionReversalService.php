<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Contribution;
use App\Models\Expense;
use App\Models\Loan;
use App\Models\MemberDueAllocation;
use App\Models\MemberMonthlyDue;
use App\Models\MerryGoRound;
use App\Models\Repayment;
use App\Models\Transaction;
use RuntimeException;

final class TransactionReversalService
{
    private ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->activityLogs = new ActivityLogService();
    }

    public function reverse(int $chamaId, int $transactionId, int $reversedByUserId, string $reason = ''): array
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('A reversal reason is required for audit purposes.');
        }

        return Database::transaction(function () use ($chamaId, $transactionId, $reversedByUserId, $reason): array {
            $transactionModel = new Transaction();
            $transaction = $transactionModel->findForUpdate($transactionId);

            if ($transaction === null || (int) $transaction['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected transaction was not found in the active chama.');
            }

            if ((int) ($transaction['is_reversal'] ?? 0) === 1) {
                throw new RuntimeException('Reversal entries cannot be reversed again.');
            }

            if ($transactionModel->findReversalForOriginal($transactionId) !== null) {
                throw new RuntimeException('This transaction has already been reversed.');
            }

            $sourceType = (string) ($transaction['source_type'] ?? '');
            $sourceId = (int) ($transaction['source_id'] ?? 0);

            if (!in_array($sourceType, ['contribution', 'loan_repayment', 'loan_disbursement', 'expense', 'merry_go_round_payout'], true) || $sourceId <= 0) {
                throw new RuntimeException('This transaction type cannot be reversed from the ledger yet.');
            }

            $snapshot = $this->buildSnapshot($transaction);
            $reversalEntryType = (string) $transaction['entry_type'] === 'credit' ? 'debit' : 'credit';
            $reversalAmount = round(abs((float) ($transaction['net_amount'] ?? $transaction['amount'] ?? 0)), 2);

            if ($reversalAmount <= 0) {
                throw new RuntimeException('The selected transaction does not have a reversible amount.');
            }

            $reversalTransactionId = (new AccountingService())->recordTransaction([
                'chama_id' => $chamaId,
                'member_id' => $transaction['member_id'] !== null ? (int) $transaction['member_id'] : null,
                'source_type' => 'reversal',
                'source_id' => $transactionId,
                'entry_type' => $reversalEntryType,
                'amount' => $reversalAmount,
                'transaction_cost' => 0,
                'description' => 'Reversal of transaction #' . $transactionId . ': ' . $reason,
                'reference_code' => $transaction['reference_code'] ?? null,
                'transaction_date' => date('Y-m-d H:i:s'),
                'created_by' => $reversedByUserId,
                'reversal_of_transaction_id' => $transactionId,
                'is_reversal' => 1,
            ]);

            match ($sourceType) {
                'contribution' => $this->reverseContributionTransaction($chamaId, $sourceId, $reversalTransactionId, $reason),
                'loan_repayment' => $this->reverseRepaymentTransaction($chamaId, $sourceId, $reversalTransactionId, $reason),
                'loan_disbursement' => $this->reverseLoanTransaction($chamaId, $sourceId, $reversalTransactionId, $reason),
                'expense' => $this->reverseExpenseTransaction($chamaId, $sourceId, $reversalTransactionId, $reason),
                'merry_go_round_payout' => $this->reverseMerryGoRoundTransaction($chamaId, $sourceId, $reversalTransactionId, $reason),
                default => throw new RuntimeException('This transaction type cannot be reversed from the ledger yet.'),
            };

            $this->activityLogs->log([
                'chama_id' => $chamaId,
                'user_id' => $reversedByUserId,
                'member_id' => $transaction['member_id'] !== null ? (int) $transaction['member_id'] : null,
                'category' => 'finance',
                'action' => 'transaction_reversed',
                'severity' => 'warning',
                'subject_type' => 'transaction',
                'subject_id' => $transactionId,
                'message' => 'Ledger transaction reversed.',
                'context' => [
                    'reversal_transaction_id' => $reversalTransactionId,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'reason' => $reason,
                ],
            ]);

            $snapshot['reversal_transaction_id'] = $reversalTransactionId;
            $snapshot['reversal_reason'] = $reason;

            return $snapshot;
        });
    }

    private function reverseContributionTransaction(int $chamaId, int $contributionId, int $reversalTransactionId, string $reason): void
    {
        $contributionModel = new Contribution();
        $contribution = $contributionModel->findForUpdate($contributionId);

        if ($contribution === null || (int) $contribution['chama_id'] !== $chamaId) {
            throw new RuntimeException('The linked contribution record could not be found.');
        }

        if ((int) ($contribution['is_reversed'] ?? 0) === 1) {
            throw new RuntimeException('This contribution has already been reversed.');
        }

        $contributionModel->markReversed($contributionId, $reversalTransactionId, $reason);
        (new Repayment())->markReversedBySource('contribution', $contributionId, $reversalTransactionId, $reason);
        (new MemberDueAllocation())->markReversedByContribution($contributionId, $reversalTransactionId, $reason);
        (new MemberMonthlyDue())->rebuildCoverageByChama($chamaId);
        $this->syncLoanStatuses($chamaId);
    }

    private function reverseRepaymentTransaction(int $chamaId, int $repaymentId, int $reversalTransactionId, string $reason): void
    {
        $repaymentModel = new Repayment();
        $repayment = $repaymentModel->findForUpdate($repaymentId);

        if ($repayment === null || (int) $repayment['chama_id'] !== $chamaId) {
            throw new RuntimeException('The linked repayment record could not be found.');
        }

        if ((int) ($repayment['is_reversed'] ?? 0) === 1) {
            throw new RuntimeException('This repayment has already been reversed.');
        }

        $repaymentModel->markReversed($repaymentId, $reversalTransactionId, $reason);
        $this->syncLoanStatuses($chamaId);
    }

    private function reverseLoanTransaction(int $chamaId, int $loanId, int $reversalTransactionId, string $reason): void
    {
        $loanModel = new Loan();
        $repaymentModel = new Repayment();
        $loan = $loanModel->findForUpdate($loanId);

        if ($loan === null || (int) $loan['chama_id'] !== $chamaId) {
            throw new RuntimeException('The linked loan record could not be found.');
        }

        if (($loan['status'] ?? '') === 'reversed') {
            throw new RuntimeException('This loan has already been reversed.');
        }

        foreach ($repaymentModel->listByLoan($loanId) as $repayment) {
            if (!$this->isLoanDisbursementSavingsOffsetRepayment($repayment)) {
                throw new RuntimeException('This loan already has repayments. Reverse the repayment entries first before reversing the disbursement.');
            }

            $this->restoreContributionSavingsAllocation(
                $chamaId,
                (int) ($repayment['source_id'] ?? 0),
                round((float) ($repayment['amount'] ?? 0), 2)
            );
            $repaymentModel->markReversed((int) $repayment['id'], $reversalTransactionId, $reason);
        }

        $loanModel->markReversed($loanId, $reversalTransactionId, $reason);
    }

    private function buildSnapshot(array $transaction): array
    {
        $snapshot = ['transaction' => $transaction];
        $sourceType = (string) $transaction['source_type'];
        $sourceId = (int) ($transaction['source_id'] ?? 0);

        if ($sourceType === 'contribution') {
            $snapshot['contribution'] = (new Contribution())->find($sourceId);
            $snapshot['auto_repayments'] = (new Repayment())->listBySource('contribution', $sourceId);
            $snapshot['due_allocations'] = (new MemberDueAllocation())->listByContribution($sourceId);
        }

        if ($sourceType === 'loan_repayment') {
            $snapshot['repayment'] = (new Repayment())->find($sourceId);
        }

        if ($sourceType === 'loan_disbursement') {
            $snapshot['loan'] = (new Loan())->find($sourceId);
        }

        if ($sourceType === 'expense') {
            $snapshot['expense'] = (new Expense())->find($sourceId);
        }

        if ($sourceType === 'merry_go_round_payout') {
            $snapshot['merry_go_round'] = (new MerryGoRound())->find($sourceId);
        }

        return $snapshot;
    }

    private function reverseExpenseTransaction(int $chamaId, int $expenseId, int $reversalTransactionId, string $reason): void
    {
        $expenseModel = new Expense();
        $expense = $expenseModel->findForUpdate($expenseId);

        if ($expense === null || (int) $expense['chama_id'] !== $chamaId) {
            throw new RuntimeException('The linked expense record could not be found.');
        }

        if ((int) ($expense['is_reversed'] ?? 0) === 1) {
            throw new RuntimeException('This expense has already been reversed.');
        }

        $expenseModel->markReversed($expenseId, $reversalTransactionId, $reason);
    }

    private function reverseMerryGoRoundTransaction(int $chamaId, int $slotId, int $reversalTransactionId, string $reason): void
    {
        $merryModel = new MerryGoRound();
        $slot = $merryModel->findForUpdate($slotId);

        if ($slot === null || (int) $slot['chama_id'] !== $chamaId) {
            throw new RuntimeException('The linked merry-go-round payout could not be found.');
        }

        if (($slot['status'] ?? '') !== 'paid') {
            throw new RuntimeException('Only paid merry-go-round payouts can be reversed.');
        }

        $merryModel->markReversed($slotId, $reversalTransactionId, $reason);
    }

    private function syncLoanStatuses(int $chamaId): void
    {
        $loanModel = new Loan();

        foreach ($loanModel->listByChama($chamaId) as $loan) {
            if (!in_array((string) ($loan['status'] ?? ''), ['approved', 'disbursed', 'closed'], true)) {
                continue;
            }

            $status = (float) $loan['outstanding_balance'] <= 0.009 ? 'closed' : 'disbursed';
            $loanModel->updateStatus((int) $loan['id'], $status);
        }
    }

    private function isLoanDisbursementSavingsOffsetRepayment(array $repayment): bool
    {
        $notes = (string) ($repayment['notes'] ?? '');

        return (int) ($repayment['ledger_posted'] ?? 1) === 0
            && (string) ($repayment['source_type'] ?? '') === 'contribution'
            && str_starts_with($notes, Repayment::LOAN_DISBURSEMENT_SAVINGS_OFFSET_NOTE_PREFIX);
    }

    private function restoreContributionSavingsAllocation(int $chamaId, int $contributionId, float $amount): void
    {
        if ($contributionId <= 0 || $amount <= 0.009) {
            throw new RuntimeException('The linked savings allocation could not be restored safely.');
        }

        $contributionModel = new Contribution();
        $contribution = $contributionModel->findForUpdate($contributionId);

        if ($contribution === null || (int) $contribution['chama_id'] !== $chamaId || (int) ($contribution['is_reversed'] ?? 0) === 1) {
            throw new RuntimeException('The linked savings contribution could not be found for loan reversal.');
        }

        $loanAppliedAmount = round((float) ($contribution['loan_applied_amount'] ?? 0), 2);

        if ($loanAppliedAmount + 0.009 < $amount) {
            throw new RuntimeException('The saved balance allocation on this loan is incomplete, so the disbursement cannot be reversed safely.');
        }

        $contributionModel->updateAllocationSummary(
            (int) $contribution['id'],
            round((float) ($contribution['due_covered_amount'] ?? 0), 2),
            round($loanAppliedAmount - $amount, 2),
            round((float) ($contribution['savings_applied_amount'] ?? 0) + $amount, 2)
        );
    }
}
