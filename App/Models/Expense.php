<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Expense extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO expenses (
                chama_id,
                expense_date,
                category,
                amount,
                transaction_cost,
                description,
                payment_method,
                reference_no,
                idempotency_key,
                approval_status,
                posted_at,
                recorded_by,
                approved_by
             ) VALUES (
                :chama_id,
                :expense_date,
                :category,
                :amount,
                :transaction_cost,
                :description,
                :payment_method,
                :reference_no,
                :idempotency_key,
                :approval_status,
                :posted_at,
                :recorded_by,
                :approved_by
             )',
            [
                'chama_id' => $data['chama_id'],
                'expense_date' => $data['expense_date'],
                'category' => $data['category'],
                'amount' => $data['amount'],
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'description' => $data['description'],
                'payment_method' => $data['payment_method'] ?? 'mpesa',
                'reference_no' => $data['reference_no'] ?: null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'approval_status' => $data['approval_status'] ?? 'posted',
                'posted_at' => $data['posted_at'] ?? null,
                'recorded_by' => $data['recorded_by'],
                'approved_by' => $data['approved_by'] ?? null,
            ]
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM expenses WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch('SELECT * FROM expenses WHERE id = :id LIMIT 1 FOR UPDATE', ['id' => $id]);
    }

    public function listByChama(int $chamaId, ?string $status = null): array
    {
        $sql = 'SELECT e.*, u.first_name, u.last_name
                FROM expenses e
                LEFT JOIN users u ON u.id = e.recorded_by
                WHERE e.chama_id = :chama_id
                AND e.is_reversed = 0';
        $params = ['chama_id' => $chamaId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND e.approval_status = :approval_status';
            $params['approval_status'] = $status;
        }

        $sql .= ' ORDER BY e.expense_date DESC, e.id DESC';

        return $this->fetchAll($sql, $params);
    }

    public function totalsByChama(int $chamaId): array
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS expense_count,
                    COALESCE(SUM(CASE WHEN approval_status = 'posted' THEN amount ELSE 0 END), 0) AS posted_amount,
                    COALESCE(SUM(CASE WHEN approval_status = 'pending' THEN amount ELSE 0 END), 0) AS pending_amount
             FROM expenses
             WHERE chama_id = :chama_id
             AND is_reversed = 0",
            ['chama_id' => $chamaId]
        ) ?: [];

        return [
            'expense_count' => (int) ($row['expense_count'] ?? 0),
            'posted_amount' => (float) ($row['posted_amount'] ?? 0),
            'pending_amount' => (float) ($row['pending_amount'] ?? 0),
        ];
    }

    public function markPosted(int $id, int $approvedByUserId): bool
    {
        return $this->execute(
            "UPDATE expenses
             SET approval_status = 'posted',
                 posted_at = COALESCE(posted_at, NOW()),
                 approved_by = :approved_by
             WHERE id = :id",
            [
                'id' => $id,
                'approved_by' => $approvedByUserId,
            ]
        );
    }

    public function markRejected(int $id): bool
    {
        return $this->execute(
            "UPDATE expenses SET approval_status = 'rejected' WHERE id = :id",
            ['id' => $id]
        );
    }

    public function markReversed(int $id, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            'UPDATE expenses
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
}
