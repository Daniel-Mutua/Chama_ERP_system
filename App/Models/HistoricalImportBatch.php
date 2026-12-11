<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class HistoricalImportBatch extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO historical_import_batches (chama_id, source_filename, source_hash, source_year, summary_json, assumptions_json, created_by)
             VALUES (:chama_id, :source_filename, :source_hash, :source_year, :summary_json, :assumptions_json, :created_by)',
            [
                'chama_id' => $data['chama_id'],
                'source_filename' => $data['source_filename'],
                'source_hash' => $data['source_hash'],
                'source_year' => $data['source_year'],
                'summary_json' => json_encode($data['summary_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'assumptions_json' => json_encode($data['assumptions_json'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_by' => $data['created_by'],
            ]
        );
    }
}
