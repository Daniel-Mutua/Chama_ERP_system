<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class TransactionDeletionLog extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO transaction_deletion_logs (chama_id, transaction_id, source_type, source_id, deleted_by, deletion_reason, snapshot)
             VALUES (:chama_id, :transaction_id, :source_type, :source_id, :deleted_by, :deletion_reason, :snapshot)',
            [
                'chama_id' => $data['chama_id'],
                'transaction_id' => $data['transaction_id'],
                'source_type' => $data['source_type'],
                'source_id' => $data['source_id'] ?? null,
                'deleted_by' => $data['deleted_by'],
                'deletion_reason' => $data['deletion_reason'] ?? null,
                'snapshot' => json_encode($data['snapshot'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
            ]
        );
    }
}
