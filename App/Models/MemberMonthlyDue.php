<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class MemberMonthlyDue extends BaseModel
{
    public function createIfMissing(int $chamaId, int $memberId, string $dueMonth, float $dueAmount): bool
    {
        return $this->execute(
            'INSERT INTO member_monthly_dues (chama_id, member_id, due_month, due_amount)
             VALUES (:chama_id, :member_id, :due_month, :due_amount)
             ON DUPLICATE KEY UPDATE id = id',
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'due_month' => $dueMonth,
                'due_amount' => $dueAmount,
            ]
        );
    }

    public function openByMemberThroughMonth(int $chamaId, int $memberId, string $throughMonth): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM member_monthly_dues
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND due_month <= :through_month
             AND status IN ('pending', 'partial')
             ORDER BY due_month ASC, id ASC",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'through_month' => $throughMonth,
            ]
        );
    }

    public function openByMemberThroughMonthForUpdate(int $chamaId, int $memberId, string $throughMonth): array
    {
        return $this->fetchAll(
            "SELECT *
             FROM member_monthly_dues
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND due_month <= :through_month
             AND status IN ('pending', 'partial')
             ORDER BY due_month ASC, id ASC
             FOR UPDATE",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'through_month' => $throughMonth,
            ]
        );
    }

    public function findByMemberAndMonth(int $chamaId, int $memberId, string $dueMonth): ?array
    {
        return $this->fetch(
            "SELECT *
             FROM member_monthly_dues
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND due_month = :due_month
             LIMIT 1",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'due_month' => $dueMonth,
            ]
        );
    }

    public function updateCoverage(int $id, float $coveredAmount): bool
    {
        return $this->execute(
            "UPDATE member_monthly_dues
             SET covered_amount = :covered_amount_value,
                 status = CASE
                    WHEN :covered_amount_for_pending <= 0 THEN 'pending'
                    WHEN :covered_amount_for_partial < due_amount THEN 'partial'
                    ELSE 'paid'
                 END
             WHERE id = :id",
            [
                'id' => $id,
                'covered_amount_value' => $coveredAmount,
                'covered_amount_for_pending' => $coveredAmount,
                'covered_amount_for_partial' => $coveredAmount,
            ]
        );
    }

    public function totalsByMember(int $chamaId, int $memberId): array
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(due_amount), 0) AS total_due,
                    COALESCE(SUM(covered_amount), 0) AS total_covered,
                    COALESCE(SUM(due_amount - covered_amount), 0) AS total_outstanding
             FROM member_monthly_dues
             WHERE chama_id = :chama_id
             AND member_id = :member_id",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        ) ?: [];

        return [
            'total_due' => (float) ($row['total_due'] ?? 0),
            'total_covered' => (float) ($row['total_covered'] ?? 0),
            'total_outstanding' => (float) ($row['total_outstanding'] ?? 0),
        ];
    }

    public function rebuildCoverageByChama(int $chamaId): bool
    {
        return $this->execute(
            "UPDATE member_monthly_dues d
             LEFT JOIN (
                SELECT due_id, SUM(amount) AS total_allocated
                FROM member_due_allocations
                WHERE chama_id = :allocation_chama_id
                AND is_reversed = 0
                GROUP BY due_id
             ) a ON a.due_id = d.id
             SET d.covered_amount = COALESCE(a.total_allocated, 0),
                 d.status = CASE
                    WHEN COALESCE(a.total_allocated, 0) <= 0 THEN 'pending'
                    WHEN COALESCE(a.total_allocated, 0) < d.due_amount THEN 'partial'
                    ELSE 'paid'
                 END
             WHERE d.chama_id = :due_chama_id",
            [
                'allocation_chama_id' => $chamaId,
                'due_chama_id' => $chamaId,
            ]
        );
    }

    public function totalOutstandingByChama(int $chamaId): float
    {
        $row = $this->fetch(
            'SELECT COALESCE(SUM(due_amount - covered_amount), 0) AS aggregate
             FROM member_monthly_dues
             WHERE chama_id = :chama_id',
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function markMonthPaid(int $chamaId, string $dueMonth): bool
    {
        return $this->execute(
            "UPDATE member_monthly_dues
             SET covered_amount = due_amount,
                 status = 'paid'
             WHERE chama_id = :chama_id
             AND due_month = :due_month",
            [
                'chama_id' => $chamaId,
                'due_month' => $dueMonth,
            ]
        );
    }
}
