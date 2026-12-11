<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Contribution extends BaseModel
{
    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM contributions WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch(
            'SELECT * FROM contributions WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => $id]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
             'INSERT INTO contributions (
                 chama_id,
                 member_id,
                 amount,
                 transaction_cost,
                 due_covered_amount,
                 registration_fee_applied_amount,
                 loan_applied_amount,
                 savings_applied_amount,
                 contribution_date,
                 schedule_type,
                 period_start,
                period_end,
                payment_method,
                reference_no,
                notes,
                idempotency_key,
                recorded_by
             ) VALUES (
                :chama_id,
                :member_id,
                 :amount,
                 :transaction_cost,
                 :due_covered_amount,
                 :registration_fee_applied_amount,
                 :loan_applied_amount,
                 :savings_applied_amount,
                 :contribution_date,
                 :schedule_type,
                 :period_start,
                :period_end,
                :payment_method,
                :reference_no,
                :notes,
                :idempotency_key,
                :recorded_by
             )',
            [
                'chama_id' => $data['chama_id'],
                'member_id' => $data['member_id'],
                'amount' => $data['amount'],
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'due_covered_amount' => $data['due_covered_amount'] ?? 0,
                'registration_fee_applied_amount' => $data['registration_fee_applied_amount'] ?? 0,
                'loan_applied_amount' => $data['loan_applied_amount'] ?? 0,
                'savings_applied_amount' => $data['savings_applied_amount'] ?? $data['amount'],
                'contribution_date' => $data['contribution_date'],
                'schedule_type' => $data['schedule_type'],
                'period_start' => $data['period_start'] ?: null,
                'period_end' => $data['period_end'] ?: null,
                'payment_method' => $data['payment_method'],
                'reference_no' => $data['reference_no'] ?: null,
                'notes' => $data['notes'] ?: null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'recorded_by' => $data['recorded_by'],
            ]
        );
    }

    public function listByChama(int $chamaId, ?int $memberId = null): array
    {
        $sql = 'SELECT c.*, m.full_name
                FROM contributions c
                INNER JOIN members m ON m.id = c.member_id
                WHERE c.chama_id = :chama_id
                AND c.is_reversed = 0';
        $params = ['chama_id' => $chamaId];

        if ($memberId !== null) {
            $sql .= ' AND c.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        $sql .= ' ORDER BY c.contribution_date DESC, c.id DESC';

        return $this->fetchAll($sql, $params);
    }

    public function historyByMember(int $chamaId, int $memberId): array
    {
        return $this->listByChama($chamaId, $memberId);
    }

    public function sumByChama(int $chamaId): float
    {
        $row = $this->fetch(
            'SELECT COALESCE(SUM(amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0',
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function sumCurrentMonth(int $chamaId): float
    {
        $row = $this->fetch(
            'SELECT COALESCE(SUM(amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND is_reversed = 0
             AND YEAR(contribution_date) = YEAR(CURDATE())
             AND MONTH(contribution_date) = MONTH(CURDATE())',
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function savingsByMember(int $chamaId, int $memberId): float
    {
        $row = $this->fetch(
            'SELECT COALESCE(SUM(savings_applied_amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND is_reversed = 0',
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function registrationFeeAppliedByMember(int $chamaId, int $memberId): float
    {
        $row = $this->fetch(
            'SELECT COALESCE(SUM(registration_fee_applied_amount), 0) AS aggregate
             FROM contributions
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND is_reversed = 0',
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function savingsBucketsByMemberForUpdate(int $chamaId, int $memberId, ?int $excludeContributionId = null): array
    {
        $params = [
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ];
        $excludeClause = '';

        if ($excludeContributionId !== null) {
            $excludeClause = ' AND id <> :exclude_contribution_id';
            $params['exclude_contribution_id'] = $excludeContributionId;
        }

        return $this->fetchAll(
            'SELECT *
             FROM contributions
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND is_reversed = 0
             ' . $excludeClause . '
             AND savings_applied_amount > 0
             ORDER BY contribution_date ASC, id ASC
             FOR UPDATE',
            $params
        );
    }

    public function updateAllocationSummary(
        int $id,
        float $dueCoveredAmount,
        float $loanAppliedAmount,
        float $savingsAppliedAmount,
        ?float $registrationFeeAppliedAmount = null
    ): bool
    {
        return $this->execute(
            'UPDATE contributions
             SET due_covered_amount = :due_covered_amount,
                 registration_fee_applied_amount = COALESCE(:registration_fee_applied_amount, registration_fee_applied_amount),
                 loan_applied_amount = :loan_applied_amount,
                 savings_applied_amount = :savings_applied_amount
             WHERE id = :id',
            [
                'id' => $id,
                'due_covered_amount' => $dueCoveredAmount,
                'registration_fee_applied_amount' => $registrationFeeAppliedAmount,
                'loan_applied_amount' => $loanAppliedAmount,
                'savings_applied_amount' => $savingsAppliedAmount,
            ]
        );
    }

    public function markReversed(int $id, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            'UPDATE contributions
             SET is_reversed = 1,
                 reversed_at = NOW(),
                 reversal_transaction_id = :reversal_transaction_id,
                 reversal_reason = :reversal_reason
             WHERE id = :id
             AND is_reversed = 0',
            [
                'id' => $id,
                'reversal_transaction_id' => $reversalTransactionId,
                'reversal_reason' => $reason,
            ]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM contributions WHERE id = :id', ['id' => $id]);
    }
}
