<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class MemberDueAllocation extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO member_due_allocations (due_id, chama_id, member_id, contribution_id, amount, allocated_on)
             VALUES (:due_id, :chama_id, :member_id, :contribution_id, :amount, :allocated_on)',
            [
                'due_id' => $data['due_id'],
                'chama_id' => $data['chama_id'],
                'member_id' => $data['member_id'],
                'contribution_id' => $data['contribution_id'],
                'amount' => $data['amount'],
                'allocated_on' => $data['allocated_on'],
            ]
        );
    }

    public function listByContribution(int $contributionId): array
    {
        return $this->fetchAll(
            'SELECT * FROM member_due_allocations
             WHERE contribution_id = :contribution_id
             AND is_reversed = 0
             ORDER BY id ASC',
            ['contribution_id' => $contributionId]
        );
    }

    public function markReversedByContribution(int $contributionId, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            'UPDATE member_due_allocations
             SET is_reversed = 1,
                 reversed_at = NOW(),
                 reversal_transaction_id = :reversal_transaction_id,
                 reversal_reason = :reversal_reason
             WHERE contribution_id = :contribution_id
             AND is_reversed = 0',
            [
                'contribution_id' => $contributionId,
                'reversal_transaction_id' => $reversalTransactionId,
                'reversal_reason' => $reason,
            ]
        );
    }

    public function deleteByContribution(int $contributionId): bool
    {
        return $this->execute(
            'DELETE FROM member_due_allocations WHERE contribution_id = :contribution_id',
            ['contribution_id' => $contributionId]
        );
    }
}
