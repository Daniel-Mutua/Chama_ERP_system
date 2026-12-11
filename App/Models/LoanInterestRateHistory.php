<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class LoanInterestRateHistory extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO loan_interest_rate_history (chama_id, rate_percent, effective_date, notes, created_by)
             VALUES (:chama_id, :rate_percent, :effective_date, :notes, :created_by)',
            [
                'chama_id' => $data['chama_id'],
                'rate_percent' => $data['rate_percent'],
                'effective_date' => $data['effective_date'],
                'notes' => $data['notes'] ?: null,
                'created_by' => $data['created_by'] ?? null,
            ]
        );
    }

    public function listByChama(int $chamaId): array
    {
        return $this->fetchAll(
            'SELECT * FROM loan_interest_rate_history
             WHERE chama_id = :chama_id
             ORDER BY effective_date DESC, id DESC',
            ['chama_id' => $chamaId]
        );
    }

    public function latestForDate(int $chamaId, string $effectiveDate): ?array
    {
        return $this->fetch(
            'SELECT * FROM loan_interest_rate_history
             WHERE chama_id = :chama_id
             AND effective_date <= :effective_date
             ORDER BY effective_date DESC, id DESC
             LIMIT 1',
            [
                'chama_id' => $chamaId,
                'effective_date' => $effectiveDate,
            ]
        );
    }
}
