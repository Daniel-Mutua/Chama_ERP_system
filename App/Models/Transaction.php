<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Transaction extends BaseModel
{
    public function find(int $id): ?array
    {
        return $this->fetch('SELECT t.*, m.full_name FROM transactions t LEFT JOIN members m ON m.id = t.member_id WHERE t.id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch(
            'SELECT * FROM transactions WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => $id]
        );
    }

    public function findBySource(string $sourceType, int $sourceId): ?array
    {
        return $this->fetch(
            'SELECT * FROM transactions WHERE source_type = :source_type AND source_id = :source_id LIMIT 1',
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
            ]
        );
    }

    public function findReversalForOriginal(int $transactionId): ?array
    {
        return $this->fetch(
            'SELECT * FROM transactions
             WHERE reversal_of_transaction_id = :transaction_id
             OR (source_type = :source_type AND source_id = :source_id)
             ORDER BY id DESC
             LIMIT 1',
            [
                'transaction_id' => $transactionId,
                'source_type' => 'reversal',
                'source_id' => $transactionId,
            ]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO transactions (
                chama_id,
                member_id,
                transaction_uid,
                source_type,
                source_id,
                entry_type,
                amount,
                transaction_cost,
                net_amount,
                opening_balance,
                closing_balance,
                balance_after,
                cumulative_transaction_cost,
                previous_transaction_hash,
                transaction_hash,
                reversal_of_transaction_id,
                is_reversal,
                description,
                reference_code,
                transaction_date,
                created_by
             ) VALUES (
                :chama_id,
                :member_id,
                :transaction_uid,
                :source_type,
                :source_id,
                :entry_type,
                :amount,
                :transaction_cost,
                :net_amount,
                :opening_balance,
                :closing_balance,
                :balance_after,
                :cumulative_transaction_cost,
                :previous_transaction_hash,
                :transaction_hash,
                :reversal_of_transaction_id,
                :is_reversal,
                :description,
                :reference_code,
                :transaction_date,
                :created_by
             )',
            [
                'chama_id' => $data['chama_id'],
                'member_id' => $data['member_id'] ?: null,
                'transaction_uid' => $data['transaction_uid'],
                'source_type' => $data['source_type'],
                'source_id' => $data['source_id'] ?: null,
                'entry_type' => $data['entry_type'],
                'amount' => $data['amount'],
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'net_amount' => $data['net_amount'] ?? 0,
                'opening_balance' => $data['opening_balance'] ?? 0,
                'closing_balance' => $data['closing_balance'] ?? ($data['balance_after'] ?? 0),
                'balance_after' => $data['balance_after'] ?? 0,
                'cumulative_transaction_cost' => $data['cumulative_transaction_cost'] ?? 0,
                'previous_transaction_hash' => $data['previous_transaction_hash'] ?? null,
                'transaction_hash' => $data['transaction_hash'] ?? null,
                'reversal_of_transaction_id' => $data['reversal_of_transaction_id'] ?? null,
                'is_reversal' => $data['is_reversal'] ?? 0,
                'description' => $data['description'],
                'reference_code' => $data['reference_code'] ?? null,
                'transaction_date' => $data['transaction_date'],
                'created_by' => $data['created_by'],
            ]
        );
    }

    public function balanceByChama(int $chamaId): float
    {
        $row = $this->fetch(
            'SELECT COALESCE(closing_balance, balance_after) AS aggregate
             FROM transactions
             WHERE chama_id = :chama_id
             ORDER BY transaction_date DESC, id DESC
             LIMIT 1',
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function latestCumulativeCostByChama(int $chamaId): float
    {
        $row = $this->fetch(
            'SELECT cumulative_transaction_cost AS aggregate
             FROM transactions
             WHERE chama_id = :chama_id
             ORDER BY transaction_date DESC, id DESC
             LIMIT 1',
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function countByChama(int $chamaId): int
    {
        $row = $this->fetch(
            'SELECT COUNT(*) AS aggregate FROM transactions WHERE chama_id = :chama_id',
            ['chama_id' => $chamaId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function recentByChama(int $chamaId, int $limit = 8): array
    {
        return $this->fetchAll(
            'SELECT t.*, m.full_name
             FROM transactions t
             LEFT JOIN members m ON m.id = t.member_id
             WHERE t.chama_id = :chama_id
             ORDER BY t.transaction_date DESC, t.id DESC
             LIMIT ' . (int) $limit,
            ['chama_id' => $chamaId]
        );
    }

    public function listByChama(int $chamaId, ?int $memberId = null, ?string $sourceType = null): array
    {
        $sql = 'SELECT t.*, m.full_name
                FROM transactions t
                LEFT JOIN members m ON m.id = t.member_id
                WHERE t.chama_id = :chama_id';
        $params = ['chama_id' => $chamaId];

        if ($memberId !== null) {
            $sql .= ' AND t.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($sourceType !== null && $sourceType !== '') {
            $sql .= ' AND t.source_type = :source_type';
            $params['source_type'] = $sourceType;
        }

        $sql .= ' ORDER BY t.transaction_date DESC, t.id DESC';

        return $this->fetchAll($sql, $params);
    }

    public function orderedByChama(int $chamaId): array
    {
        return $this->fetchAll(
            'SELECT * FROM transactions WHERE chama_id = :chama_id ORDER BY transaction_date ASC, id ASC',
            ['chama_id' => $chamaId]
        );
    }

    public function updateLedgerState(
        int $id,
        float $netAmount,
        float $openingBalance,
        float $closingBalance,
        float $cumulativeTransactionCost,
        ?string $previousTransactionHash,
        ?string $transactionHash
    ): bool
    {
        return $this->execute(
            'UPDATE transactions
             SET net_amount = :net_amount,
                 opening_balance = :opening_balance,
                 closing_balance = :closing_balance,
                 balance_after = :balance_after,
                 cumulative_transaction_cost = :cumulative_transaction_cost,
                 previous_transaction_hash = :previous_transaction_hash,
                 transaction_hash = :transaction_hash
             WHERE id = :id',
            [
                'id' => $id,
                'net_amount' => $netAmount,
                'opening_balance' => $openingBalance,
                'closing_balance' => $closingBalance,
                'balance_after' => $closingBalance,
                'cumulative_transaction_cost' => $cumulativeTransactionCost,
                'previous_transaction_hash' => $previousTransactionHash,
                'transaction_hash' => $transactionHash,
            ]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM transactions WHERE id = :id', ['id' => $id]);
    }
}
