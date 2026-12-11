<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Contribution;
use App\Models\Member;
use RuntimeException;

final class ContributionService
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
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);
        $memberId = (int) ($data['member_id'] ?? 0);
        $contributionDate = trim((string) ($data['contribution_date'] ?? ''));
        $idempotencyKey = $this->resolveIdempotencyKey($data['idempotency_key'] ?? null);

        if ($memberId <= 0) {
            throw new RuntimeException('A valid member is required before recording a contribution.');
        }

        if ($amount <= 0) {
            throw new RuntimeException('Contribution amount must be greater than zero.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        if ($contributionDate === '') {
            throw new RuntimeException('Contribution date is required.');
        }

        return Database::transaction(function () use ($chamaId, $recordedByUserId, $data, $memberId, $amount, $transactionCost, $contributionDate, $idempotencyKey): int {
            return $this->idempotency->execute(
                $chamaId,
                'contribution',
                $idempotencyKey,
                [
                    'member_id' => $memberId,
                    'amount' => $amount,
                    'transaction_cost' => $transactionCost,
                    'contribution_date' => $contributionDate,
                    'schedule_type' => $data['schedule_type'] ?? null,
                    'payment_method' => $data['payment_method'] ?? null,
                    'reference_no' => $data['reference_no'] ?? null,
                ],
                $recordedByUserId,
                function () use ($chamaId, $recordedByUserId, $data, $memberId, $amount, $transactionCost, $contributionDate, $idempotencyKey): array {
                    $member = (new Member())->findForUpdate($memberId);

                    if ($member === null || (int) $member['chama_id'] !== $chamaId) {
                        throw new RuntimeException('The selected member does not belong to this chama.');
                    }

                    if (($member['status'] ?? '') !== 'active') {
                        throw new RuntimeException('Only active members can have contributions recorded.');
                    }

                    $contributionModel = new Contribution();
                    $monthlyDueService = new MonthlyDueService();
                    $repaymentService = new RepaymentService();
                    $referenceNo = trim((string) ($data['reference_no'] ?? ''));
                    $notes = trim((string) ($data['notes'] ?? ''));

                    $contributionId = $contributionModel->create([
                        'chama_id' => $chamaId,
                        'member_id' => $memberId,
                        'amount' => $amount,
                        'transaction_cost' => $transactionCost,
                        'due_covered_amount' => 0,
                        'registration_fee_applied_amount' => 0,
                        'loan_applied_amount' => 0,
                        'savings_applied_amount' => $amount,
                        'contribution_date' => $contributionDate,
                        'schedule_type' => $data['schedule_type'],
                        'period_start' => $data['period_start'] ?? null,
                        'period_end' => $data['period_end'] ?? null,
                        'payment_method' => $data['payment_method'],
                        'reference_no' => $referenceNo,
                        'notes' => $notes,
                        'idempotency_key' => $idempotencyKey,
                        'recorded_by' => $recordedByUserId,
                    ]);

                    $dueCoveredAmount = $monthlyDueService->applyPayment(
                        $chamaId,
                        $memberId,
                        $amount,
                        $contributionDate,
                        $contributionId
                    );
                    $remainingAfterDues = max(0, round($amount - $dueCoveredAmount, 2));
                    $registrationFeeAppliedAmount = $this->applyRegistrationFee(
                        $contributionModel,
                        $member,
                        $chamaId,
                        $memberId,
                        $remainingAfterDues
                    );
                    $remainingAfterCharges = max(0, round($remainingAfterDues - $registrationFeeAppliedAmount, 2));

                    $loanAppliedAmount = $repaymentService->autoApplyContributionToLoans(
                        $chamaId,
                        $memberId,
                        $remainingAfterCharges,
                        $contributionDate,
                        (string) $data['payment_method'],
                        $recordedByUserId,
                        $contributionId,
                        $referenceNo,
                        'Auto-applied from contribution by ' . $member['full_name']
                    );
                    $savingsAppliedAmount = max(0, round($amount - $dueCoveredAmount - $registrationFeeAppliedAmount - $loanAppliedAmount, 2));

                    if (($dueCoveredAmount + $registrationFeeAppliedAmount + $loanAppliedAmount + $savingsAppliedAmount) - $amount > 0.009) {
                        throw new RuntimeException('Contribution allocation exceeded the received amount. The transaction was cancelled.');
                    }

                    $contributionModel->updateAllocationSummary(
                        $contributionId,
                        $dueCoveredAmount,
                        $loanAppliedAmount,
                        $savingsAppliedAmount,
                        $registrationFeeAppliedAmount
                    );

                    $ledgerId = (new AccountingService())->recordTransaction([
                        'chama_id' => $chamaId,
                        'member_id' => $memberId,
                        'source_type' => 'contribution',
                        'source_id' => $contributionId,
                        'entry_type' => 'credit',
                        'amount' => $amount,
                        'transaction_cost' => $transactionCost,
                        'description' => 'Contribution from ' . $member['full_name'],
                        'reference_code' => $referenceNo !== '' ? $referenceNo : null,
                        'transaction_date' => $contributionDate . ' 09:00:00',
                        'created_by' => $recordedByUserId,
                    ]);

                    $this->activityLogs->log([
                        'chama_id' => $chamaId,
                        'user_id' => $recordedByUserId,
                        'member_id' => $memberId,
                        'category' => 'finance',
                        'action' => 'contribution_recorded',
                        'subject_type' => 'contribution',
                        'subject_id' => $contributionId,
                        'message' => 'Contribution recorded successfully.',
                        'context' => [
                            'ledger_transaction_id' => $ledgerId,
                            'amount' => $amount,
                            'transaction_cost' => $transactionCost,
                            'due_covered_amount' => $dueCoveredAmount,
                            'registration_fee_applied_amount' => $registrationFeeAppliedAmount,
                            'loan_applied_amount' => $loanAppliedAmount,
                            'savings_applied_amount' => $savingsAppliedAmount,
                            'idempotency_key' => $idempotencyKey,
                        ],
                    ]);

                    (new NotificationService())->notifyMember(
                        $chamaId,
                        $memberId,
                        'payment_confirmed',
                        'Contribution recorded',
                        'Your payment of ' . format_money($amount) . ' has been allocated to your member account.',
                        url('member-portal/contributions'),
                        'contribution-recorded-' . $contributionId,
                        ['contribution_id' => $contributionId]
                    );

                    return [
                        'resource_type' => 'contribution',
                        'resource_id' => $contributionId,
                        'result' => $contributionId,
                    ];
                }
            );
        });
    }

    private function applyRegistrationFee(
        Contribution $contributionModel,
        array $member,
        int $chamaId,
        int $memberId,
        float $amount
    ): float {
        if ($amount <= 0.009) {
            return 0.0;
        }

        if (empty($member['registration_fee_required']) || empty($member['joined_at'])) {
            return 0.0;
        }

        $requiredAmount = round((float) ($member['registration_fee_amount'] ?? 0), 2);

        if ($requiredAmount <= 0.009) {
            return 0.0;
        }

        $alreadyApplied = round($contributionModel->registrationFeeAppliedByMember($chamaId, $memberId), 2);
        $outstanding = max(0, round($requiredAmount - $alreadyApplied, 2));

        if ($outstanding <= 0.009) {
            return 0.0;
        }

        return round(min($amount, $outstanding), 2);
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
