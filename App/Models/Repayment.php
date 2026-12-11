<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Repayment extends BaseModel
{
    public const LOAN_DISBURSEMENT_SAVINGS_OFFSET_NOTE_PREFIX = 'Auto-applied from saved member balance during loan disbursement';

    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM repayments WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch(
            'SELECT * FROM repayments WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => $id]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO repayments (
                loan_id,
                chama_id,
                member_id,
                amount,
                transaction_cost,
                ledger_posted,
                source_type,
                source_id,
                payment_date,
                payment_method,
                reference_no,
                notes,
                idempotency_key,
                recorded_by
             ) VALUES (
                :loan_id,
                :chama_id,
                :member_id,
                :amount,
                :transaction_cost,
                :ledger_posted,
                :source_type,
                :source_id,
                :payment_date,
                :payment_method,
                :reference_no,
                :notes,
                :idempotency_key,
                :recorded_by
             )',
            [
                'loan_id' => $data['loan_id'],
                'chama_id' => $data['chama_id'],
                'member_id' => $data['member_id'],
                'amount' => $data['amount'],
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'ledger_posted' => $data['ledger_posted'] ?? 1,
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'payment_date' => $data['payment_date'],
                'payment_method' => $data['payment_method'],
                'reference_no' => $data['reference_no'] ?: null,
                'notes' => $data['notes'] ?: null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
                'recorded_by' => $data['recorded_by'],
            ]
        );
    }

    public function listByLoan(int $loanId): array
    {
        return $this->fetchAll(
            'SELECT * FROM repayments WHERE loan_id = :loan_id AND is_reversed = 0 ORDER BY payment_date DESC, id DESC',
            ['loan_id' => $loanId]
        );
    }

    public function listAllByLoan(int $loanId): array
    {
        return $this->fetchAll(
            'SELECT * FROM repayments WHERE loan_id = :loan_id ORDER BY payment_date DESC, id DESC',
            ['loan_id' => $loanId]
        );
    }

    public function listManualByChama(int $chamaId): array
    {
        return $this->fetchAll(
            "SELECT r.*, m.full_name
             FROM repayments r
             INNER JOIN members m ON m.id = r.member_id
             WHERE r.chama_id = :chama_id
             AND r.is_reversed = 0
             AND r.ledger_posted = 1
             ORDER BY r.payment_date ASC, r.id ASC",
            ['chama_id' => $chamaId]
        );
    }

    public function listBySource(string $sourceType, int $sourceId): array
    {
        return $this->fetchAll(
            'SELECT * FROM repayments
             WHERE source_type = :source_type
             AND source_id = :source_id
             AND is_reversed = 0
             ORDER BY id ASC',
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]
        );
    }

    public function markReversed(int $id, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            'UPDATE repayments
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

    public function markReversedBySource(string $sourceType, int $sourceId, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            'UPDATE repayments
             SET is_reversed = 1,
                 reversed_at = NOW(),
                 reversal_transaction_id = :reversal_transaction_id,
                 reversal_reason = :reversal_reason
             WHERE source_type = :source_type
             AND source_id = :source_id
             AND is_reversed = 0',
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'reversal_transaction_id' => $reversalTransactionId,
                'reversal_reason' => $reason,
            ]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM repayments WHERE id = :id', ['id' => $id]);
    }

    public function deleteBySource(string $sourceType, int $sourceId): bool
    {
        return $this->execute(
            'DELETE FROM repayments WHERE source_type = :source_type AND source_id = :source_id',
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]
        );
    }
}
