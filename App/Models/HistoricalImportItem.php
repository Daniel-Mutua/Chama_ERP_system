<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class HistoricalImportItem extends BaseModel
{
    public function existsBySourceKey(string $sourceKey): bool
    {
        $row = $this->fetch(
            'SELECT id FROM historical_import_items WHERE source_key = :source_key LIMIT 1',
            ['source_key' => $sourceKey]
        );

        return $row !== null;
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO historical_import_items (
                batch_id,
                source_key,
                entry_type,
                member_name,
                member_id,
                contribution_id,
                loan_id,
                row_date,
                amount,
                raw_paid_in,
                raw_paid_out,
                raw_interest,
                raw_payload
             ) VALUES (
                :batch_id,
                :source_key,
                :entry_type,
                :member_name,
                :member_id,
                :contribution_id,
                :loan_id,
                :row_date,
                :amount,
                :raw_paid_in,
                :raw_paid_out,
                :raw_interest,
                :raw_payload
             )',
            [
                'batch_id' => $data['batch_id'],
                'source_key' => $data['source_key'],
                'entry_type' => $data['entry_type'],
                'member_name' => $data['member_name'],
                'member_id' => $data['member_id'] ?? null,
                'contribution_id' => $data['contribution_id'] ?? null,
                'loan_id' => $data['loan_id'] ?? null,
                'row_date' => $data['row_date'] ?? null,
                'amount' => $data['amount'] ?? null,
                'raw_paid_in' => $data['raw_paid_in'] ?? null,
                'raw_paid_out' => $data['raw_paid_out'] ?? null,
                'raw_interest' => $data['raw_interest'] ?? null,
                'raw_payload' => json_encode($data['raw_payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            ]
        );
    }
}
