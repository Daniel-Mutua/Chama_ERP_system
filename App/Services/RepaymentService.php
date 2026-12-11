<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Loan;
use App\Models\Repayment;
use RuntimeException;

final class RepaymentService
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
        $loanId = (int) ($data['loan_id'] ?? 0);
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);
        $paymentDate = trim((string) ($data['payment_date'] ?? ''));
        $idempotencyKey = $this->resolveIdempotencyKey($data['idempotency_key'] ?? null);

        if ($loanId <= 0) {
            throw new RuntimeException('A valid loan is required before recording a repayment.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('Repayment amount must be greater than zero.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        if ($paymentDate === '') {
            throw new RuntimeException('Repayment date is required.');
        }

        return Database::transaction(function () use ($chamaId, $recordedByUserId, $data, $loanId, $amount, $transactionCost, $paymentDate, $idempotencyKey): int {
            return $this->idempotency->execute(
                $chamaId,
                'loan_repayment',
                $idempotencyKey,
                [
                    'loan_id' => $loanId,
                    'amount' => $amount,
                    'transaction_cost' => $transactionCost,
                    'payment_date' => $paymentDate,
                    'payment_method' => $data['payment_method'] ?? null,
                    'reference_no' => $data['reference_no'] ?? null,
                ],
                $recordedByUserId,
                function () use ($chamaId, $recordedByUserId, $data, $loanId, $amount, $transactionCost, $paymentDate, $idempotencyKey): array {
                    $loanModel = new Loan();
                    $loan = $loanModel->findForUpdate($loanId);

                    if ($loan === null || (int) $loan['chama_id'] !== $chamaId) {
                        throw new RuntimeException('The selected loan does not belong to this chama.');
                    }

                    if (!in_array((string) ($loan['status'] ?? ''), ['approved', 'disbursed', 'closed'], true)) {
                        throw new RuntimeException('Repayments can only be posted against approved or disbursed loans.');
                    }

                    $outstandingBefore = $loanModel->outstandingBalanceByLoan($loanId);

                    if ($outstandingBefore <= 0.009) {
                        throw new RuntimeException('This loan is already fully repaid.');
                    }

                    if ($amount - $outstandingBefore > 0.009) {
                        throw new RuntimeException('Repayment amount cannot exceed the current outstanding loan balance.');
                    }

                    $referenceNo = trim((string) ($data['reference_no'] ?? ''));
                    $notes = trim((string) ($data['notes'] ?? ''));
                    $repaymentId = (new Repayment())->create([
                        'loan_id' => $loanId,
                        'chama_id' => $chamaId,
                        'member_id' => (int) $loan['member_id'],
                        'amount' => $amount,
                        'transaction_cost' => $transactionCost,
                        'ledger_posted' => 1,
                        'source_type' => null,
                        'source_id' => null,
                        'payment_date' => $paymentDate,
                        'payment_method' => (string) $data['payment_method'],
                        'reference_no' => $referenceNo,
                        'notes' => $notes,
                        'idempotency_key' => $idempotencyKey,
                        'recorded_by' => $recordedByUserId,
                    ]);

                    $ledgerId = (new AccountingService())->recordTransaction([
                        'chama_id' => $chamaId,
                        'member_id' => (int) $loan['member_id'],
                        'source_type' => 'loan_repayment',
                        'source_id' => $repaymentId,
                        'entry_type' => 'credit',
                        'amount' => $amount,
                        'transaction_cost' => $transactionCost,
                        'description' => 'Loan repayment received',
                        'reference_code' => $referenceNo !== '' ? $referenceNo : null,
                        'transaction_date' => $paymentDate . ' 15:00:00',
                        'created_by' => $recordedByUserId,
                    ]);

                    $outstandingAfter = $loanModel->outstandingBalanceByLoan($loanId);

                    if ($outstandingAfter <= 0.009) {
                        $loanModel->updateStatus($loanId, 'closed');
                    } elseif (($loan['status'] ?? '') === 'closed') {
                        $loanModel->updateStatus($loanId, 'disbursed');
                    }

                    $this->activityLogs->log([
                        'chama_id' => $chamaId,
                        'user_id' => $recordedByUserId,
                        'member_id' => (int) $loan['member_id'],
                        'category' => 'finance',
                        'action' => 'repayment_recorded',
                        'subject_type' => 'repayment',
                        'subject_id' => $repaymentId,
                        'message' => 'Loan repayment recorded successfully.',
                        'context' => [
                            'ledger_transaction_id' => $ledgerId,
                            'loan_id' => $loanId,
                            'amount' => $amount,
                            'transaction_cost' => $transactionCost,
                            'outstanding_before' => $outstandingBefore,
                            'outstanding_after' => $outstandingAfter,
                            'idempotency_key' => $idempotencyKey,
                        ],
                    ]);

                    return [
                        'resource_type' => 'repayment',
                        'resource_id' => $repaymentId,
                        'result' => $repaymentId,
                    ];
                }
            );
        });
    }

    public function autoApplyContributionToLoans(
        int $chamaId,
        int $memberId,
        float $amount,
        string $paymentDate,
        string $paymentMethod,
        int $recordedByUserId,
        int $contributionId,
        ?string $referenceNo = null,
        string $notes = ''
    ): float {
        $loanModel = new Loan();
        $remaining = round($amount, 2);
        $applied = 0.0;

        foreach ($loanModel->openLoansByMemberForUpdate($chamaId, $memberId) as $loan) {
            if ($remaining <= 0.009) {
                break;
            }

            $outstanding = (float) $loan['outstanding_balance'];

            if ($outstanding <= 0.009) {
                continue;
            }

            $allocation = round(min($remaining, $outstanding), 2);

            (new Repayment())->create([
                'loan_id' => (int) $loan['id'],
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'amount' => $allocation,
                'transaction_cost' => 0,
                'ledger_posted' => 0,
                'source_type' => 'contribution',
                'source_id' => $contributionId,
                'payment_date' => $paymentDate,
                'payment_method' => $paymentMethod,
                'reference_no' => $referenceNo,
                'notes' => trim($notes) !== '' ? $notes : 'Auto-applied from member contribution',
                'recorded_by' => $recordedByUserId,
            ]);

            if ($loanModel->outstandingBalanceByLoan((int) $loan['id']) <= 0.009) {
                $loanModel->updateStatus((int) $loan['id'], 'closed');
            }

            $applied = round($applied + $allocation, 2);
            $remaining = round($remaining - $allocation, 2);
        }

        return $applied;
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
