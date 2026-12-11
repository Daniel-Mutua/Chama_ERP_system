<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class MerryGoRound extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO merry_go_round (
                chama_id,
                member_id,
                cycle_name,
                payout_order,
                payout_amount,
                scheduled_payout_date,
                actual_payout_date,
                status,
                payment_method,
                reference_no,
                transaction_cost,
                notes,
                paid_by,
                idempotency_key
             ) VALUES (
                :chama_id,
                :member_id,
                :cycle_name,
                :payout_order,
                :payout_amount,
                :scheduled_payout_date,
                :actual_payout_date,
                :status,
                :payment_method,
                :reference_no,
                :transaction_cost,
                :notes,
                :paid_by,
                :idempotency_key
             )',
            [
                'chama_id' => $data['chama_id'],
                'member_id' => $data['member_id'],
                'cycle_name' => $data['cycle_name'],
                'payout_order' => $data['payout_order'],
                'payout_amount' => $data['payout_amount'],
                'scheduled_payout_date' => $data['scheduled_payout_date'],
                'actual_payout_date' => $data['actual_payout_date'] ?? null,
                'status' => $data['status'] ?? 'pending',
                'payment_method' => $data['payment_method'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'paid_by' => $data['paid_by'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM merry_go_round WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch('SELECT * FROM merry_go_round WHERE id = :id LIMIT 1 FOR UPDATE', ['id' => $id]);
    }

    public function listByChama(int $chamaId, ?string $cycleName = null): array
    {
        $sql = 'SELECT mgr.*, m.full_name
                FROM merry_go_round mgr
                INNER JOIN members m ON m.id = mgr.member_id
                WHERE mgr.chama_id = :chama_id';
        $params = ['chama_id' => $chamaId];

        if ($cycleName !== null && $cycleName !== '') {
            $sql .= ' AND mgr.cycle_name = :cycle_name';
            $params['cycle_name'] = $cycleName;
        }

        $sql .= ' ORDER BY mgr.scheduled_payout_date ASC, mgr.payout_order ASC, mgr.id ASC';

        return $this->fetchAll($sql, $params);
    }

    public function cycleNames(int $chamaId): array
    {
        return $this->fetchAll(
            'SELECT cycle_name,
                    COUNT(*) AS slot_count,
                    COALESCE(SUM(CASE WHEN status = "paid" THEN payout_amount ELSE 0 END), 0) AS paid_amount,
                    COALESCE(SUM(CASE WHEN status = "pending" THEN payout_amount ELSE 0 END), 0) AS pending_amount
             FROM merry_go_round
             WHERE chama_id = :chama_id
             GROUP BY cycle_name
             ORDER BY MAX(scheduled_payout_date) DESC, cycle_name ASC',
            ['chama_id' => $chamaId]
        );
    }

    public function summary(int $chamaId): array
    {
        $row = $this->fetch(
            'SELECT COUNT(*) AS slot_count,
                    COALESCE(SUM(CASE WHEN status = "paid" THEN payout_amount ELSE 0 END), 0) AS paid_amount,
                    COALESCE(SUM(CASE WHEN status = "pending" THEN payout_amount ELSE 0 END), 0) AS pending_amount,
                    COALESCE(SUM(CASE WHEN status = "skipped" THEN payout_amount ELSE 0 END), 0) AS skipped_amount
             FROM merry_go_round
             WHERE chama_id = :chama_id',
            ['chama_id' => $chamaId]
        ) ?: [];

        return [
            'slot_count' => (int) ($row['slot_count'] ?? 0),
            'paid_amount' => (float) ($row['paid_amount'] ?? 0),
            'pending_amount' => (float) ($row['pending_amount'] ?? 0),
            'skipped_amount' => (float) ($row['skipped_amount'] ?? 0),
        ];
    }

    public function markPaid(int $id, array $data): bool
    {
        return $this->execute(
            "UPDATE merry_go_round
             SET status = 'paid',
                 actual_payout_date = :actual_payout_date,
                 payment_method = :payment_method,
                 reference_no = :reference_no,
                 transaction_cost = :transaction_cost,
                 notes = :notes,
                 paid_by = :paid_by,
                 idempotency_key = :idempotency_key
             WHERE id = :id
             AND status = 'pending'",
            [
                'id' => $id,
                'actual_payout_date' => $data['actual_payout_date'],
                'payment_method' => $data['payment_method'],
                'reference_no' => $data['reference_no'] ?? null,
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'notes' => $data['notes'] ?? null,
                'paid_by' => $data['paid_by'],
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]
        );
    }

    public function markSkipped(int $id, string $notes = ''): bool
    {
        return $this->execute(
            "UPDATE merry_go_round
             SET status = 'skipped',
                 notes = :notes
             WHERE id = :id
             AND status = 'pending'",
            [
                'id' => $id,
                'notes' => $notes !== '' ? $notes : null,
            ]
        );
    }

    public function markReversed(int $id, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            "UPDATE merry_go_round
             SET status = 'pending',
                 actual_payout_date = NULL,
                 reversal_transaction_id = :reversal_transaction_id,
                 reversal_reason = :reversal_reason
             WHERE id = :id
             AND status = 'paid'",
            [
                'id' => $id,
                'reversal_transaction_id' => $reversalTransactionId,
                'reversal_reason' => $reason,
            ]
        );
    }
}
