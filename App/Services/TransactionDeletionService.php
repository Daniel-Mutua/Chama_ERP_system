<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Contribution;
use App\Models\Loan;
use App\Models\MemberDueAllocation;
use App\Models\MemberMonthlyDue;
use App\Models\Repayment;
use App\Models\Transaction;
use RuntimeException;

final class TransactionDeletionService
{
    public function delete(int $chamaId, int $transactionId, int $deletedByUserId, string $reason = ''): array
    {
        $transaction = (new Transaction())->find($transactionId);

        if ($transaction === null || (int) $transaction['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected transaction was not found in the active chama.');
        }

        if ((int) ($transaction['is_reversal'] ?? 0) === 1 || ($transaction['source_type'] ?? '') === 'reversal') {
            return $this->purgeReversedBundle($chamaId, $transactionId, $deletedByUserId, $reason);
        }

        $result = (new TransactionReversalService())->reverse($chamaId, $transactionId, $deletedByUserId, $reason);
        $result['operation'] = 'reversed';

        return $result;
    }

    private function purgeReversedBundle(int $chamaId, int $reversalTransactionId, int $deletedByUserId, string $reason = ''): array
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('A deletion reason is required for audit purposes.');
        }

        return Database::transaction(function () use ($chamaId, $reversalTransactionId, $deletedByUserId, $reason): array {
            $transactionModel = new Transaction();
            $reversal = $transactionModel->findForUpdate($reversalTransactionId);

            if ($reversal === null || (int) $reversal['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected reversal transaction was not found in the active chama.');
            }

            if ((int) ($reversal['is_reversal'] ?? 0) !== 1 && ($reversal['source_type'] ?? '') !== 'reversal') {
                throw new RuntimeException('Only reversal transactions can be permanently deleted.');
            }

            $originalTransactionId = (int) ($reversal['reversal_of_transaction_id'] ?? $reversal['source_id'] ?? 0);

            if ($originalTransactionId <= 0) {
                throw new RuntimeException('This reversal entry is missing its original transaction link.');
            }

            $original = $transactionModel->findForUpdate($originalTransactionId);

            if ($original === null || (int) $original['chama_id'] !== $chamaId) {
                throw new RuntimeException('The original transaction linked to this reversal could not be found.');
            }

            $linkedReversal = $transactionModel->findReversalForOriginal($originalTransactionId);

            if ($linkedReversal === null || (int) $linkedReversal['id'] !== $reversalTransactionId) {
                throw new RuntimeException('This reversal entry is no longer the active reversal for the original transaction.');
            }

            $sourceType = (string) ($original['source_type'] ?? '');
            $sourceId = (int) ($original['source_id'] ?? 0);

            if (!in_array($sourceType, ['contribution', 'loan_repayment', 'loan_disbursement'], true) || $sourceId <= 0) {
                throw new RuntimeException('This reversed transaction bundle cannot be permanently deleted.');
            }

            $snapshot = [
                'operation' => 'deleted',
                'deleted_reversal_transaction_id' => $reversalTransactionId,
                'deleted_original_transaction_id' => $originalTransactionId,
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'reason' => $reason,
            ];

            match ($sourceType) {
                'contribution' => $this->deleteContributionBundle($chamaId, $sourceId, $reversalTransactionId),
                'loan_repayment' => $this->deleteRepaymentBundle($chamaId, $sourceId, $reversalTransactionId),
                'loan_disbursement' => $this->deleteLoanBundle($chamaId, $sourceId, $reversalTransactionId),
                default => throw new RuntimeException('This reversed transaction bundle cannot be permanently deleted.'),
            };

            $transactionModel->delete($reversalTransactionId);
            $transactionModel->delete($originalTransactionId);

            $accounting = new AccountingService();
            $accounting->recalculateLedger($chamaId);
            $accounting->refreshPolicyAnchors($chamaId);

            (new ActivityLogService())->log([
                'chama_id' => $chamaId,
                'user_id' => $deletedByUserId,
                'member_id' => $original['member_id'] !== null ? (int) $original['member_id'] : null,
                'category' => 'finance',
                'action' => 'reversed_bundle_deleted',
                'severity' => 'warning',
                'subject_type' => 'transaction',
                'subject_id' => $originalTransactionId,
                'message' => 'A reversed transaction bundle was permanently deleted.',
                'context' => $snapshot,
            ]);

            return $snapshot;
        });
    }

    private function deleteContributionBundle(int $chamaId, int $contributionId, int $reversalTransactionId): void
    {
        $contributionModel = new Contribution();
        $contribution = $contributionModel->findForUpdate($contributionId);

        if ($contribution === null || (int) $contribution['chama_id'] !== $chamaId) {
            throw new RuntimeException('The reversed contribution record could not be found.');
        }

        if ((int) ($contribution['is_reversed'] ?? 0) !== 1) {
            throw new RuntimeException('Only reversed contributions can be permanently deleted.');
        }

        if ((int) ($contribution['reversal_transaction_id'] ?? 0) !== $reversalTransactionId) {
            throw new RuntimeException('This contribution is no longer linked to the selected reversal entry.');
        }

        (new Repayment())->deleteBySource('contribution', $contributionId);
        (new MemberDueAllocation())->deleteByContribution($contributionId);
        $contributionModel->delete($contributionId);
        (new MemberMonthlyDue())->rebuildCoverageByChama($chamaId);
        $this->syncLoanStatuses($chamaId);
    }

    private function deleteRepaymentBundle(int $chamaId, int $repaymentId, int $reversalTransactionId): void
    {
        $repaymentModel = new Repayment();
        $repayment = $repaymentModel->findForUpdate($repaymentId);

        if ($repayment === null || (int) $repayment['chama_id'] !== $chamaId) {
            throw new RuntimeException('The reversed repayment record could not be found.');
        }

        if ((int) ($repayment['is_reversed'] ?? 0) !== 1) {
            throw new RuntimeException('Only reversed repayments can be permanently deleted.');
        }

        if ((int) ($repayment['reversal_transaction_id'] ?? 0) !== $reversalTransactionId) {
            throw new RuntimeException('This repayment is no longer linked to the selected reversal entry.');
        }

        $repaymentModel->delete($repaymentId);
        $this->syncLoanStatuses($chamaId);
    }

    private function deleteLoanBundle(int $chamaId, int $loanId, int $reversalTransactionId): void
    {
        $loanModel = new Loan();
        $repaymentModel = new Repayment();
        $loan = $loanModel->findForUpdate($loanId);

        if ($loan === null || (int) $loan['chama_id'] !== $chamaId) {
            throw new RuntimeException('The reversed loan record could not be found.');
        }

        if (($loan['status'] ?? '') !== 'reversed') {
            throw new RuntimeException('Only reversed loans can be permanently deleted.');
        }

        if ((int) ($loan['reversal_transaction_id'] ?? 0) !== $reversalTransactionId) {
            throw new RuntimeException('This loan is no longer linked to the selected reversal entry.');
        }

        foreach ($repaymentModel->listAllByLoan($loanId) as $repayment) {
            if (
                !$this->isLoanDisbursementSavingsOffsetRepayment($repayment)
                || (int) ($repayment['is_reversed'] ?? 0) !== 1
            ) {
                throw new RuntimeException('This reversed loan still has repayment history attached, so it cannot be permanently deleted safely.');
            }

            $repaymentModel->delete((int) $repayment['id']);
        }

        $loanModel->delete($loanId);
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
}
