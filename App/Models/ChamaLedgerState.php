<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ChamaLedgerState extends BaseModel
{
    public function findByChama(int $chamaId): ?array
    {
        return $this->fetch(
            'SELECT * FROM chama_ledger_states WHERE chama_id = :chama_id LIMIT 1',
            ['chama_id' => $chamaId]
        );
    }

    public function ensureExists(int $chamaId, float $openingBalance): void
    {
        $this->execute(
            'INSERT INTO chama_ledger_states (chama_id, current_balance, cumulative_transaction_cost, last_transaction_hash)
             VALUES (:chama_id, :current_balance, :cumulative_transaction_cost, :last_transaction_hash)
             ON DUPLICATE KEY UPDATE chama_id = chama_id',
            [
                'chama_id' => $chamaId,
                'current_balance' => $openingBalance,
                'cumulative_transaction_cost' => 0,
                'last_transaction_hash' => null,
            ]
        );
    }

    public function lockForChama(int $chamaId): ?array
    {
        return $this->fetch(
            'SELECT * FROM chama_ledger_states WHERE chama_id = :chama_id LIMIT 1 FOR UPDATE',
            ['chama_id' => $chamaId]
        );
    }

    public function updateState(int $chamaId, ?int $transactionId, float $currentBalance, float $cumulativeTransactionCost, ?string $lastTransactionHash): bool
    {
        return $this->execute(
            'UPDATE chama_ledger_states
             SET current_transaction_id = :current_transaction_id,
                 current_balance = :current_balance,
                 cumulative_transaction_cost = :cumulative_transaction_cost,
                 last_transaction_hash = :last_transaction_hash
             WHERE chama_id = :chama_id',
            [
                'chama_id' => $chamaId,
                'current_transaction_id' => $transactionId,
                'current_balance' => $currentBalance,
                'cumulative_transaction_cost' => $cumulativeTransactionCost,
                'last_transaction_hash' => $lastTransactionHash,
            ]
        );
    }
}
