<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class IdempotencyKey extends BaseModel
{
    public function findForUpdate(int $chamaId, string $operationType, string $idempotencyKey): ?array
    {
        return $this->fetch(
            'SELECT * FROM idempotency_keys
             WHERE chama_id = :chama_id
             AND operation_type = :operation_type
             AND idempotency_key = :idempotency_key
             LIMIT 1
             FOR UPDATE',
            [
                'chama_id' => $chamaId,
                'operation_type' => $operationType,
                'idempotency_key' => $idempotencyKey,
            ]
        );
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO idempotency_keys (chama_id, operation_type, idempotency_key, request_fingerprint, status, resource_type, resource_id, created_by)
             VALUES (:chama_id, :operation_type, :idempotency_key, :request_fingerprint, :status, :resource_type, :resource_id, :created_by)',
            [
                'chama_id' => $data['chama_id'],
                'operation_type' => $data['operation_type'],
                'idempotency_key' => $data['idempotency_key'],
                'request_fingerprint' => $data['request_fingerprint'],
                'status' => $data['status'] ?? 'processing',
                'resource_type' => $data['resource_type'] ?? null,
                'resource_id' => $data['resource_id'] ?? null,
                'created_by' => $data['created_by'] ?? null,
            ]
        );
    }

    public function complete(int $id, string $resourceType, int $resourceId): bool
    {
        return $this->execute(
            'UPDATE idempotency_keys
             SET status = :status,
                 resource_type = :resource_type,
                 resource_id = :resource_id
             WHERE id = :id',
            [
                'id' => $id,
                'status' => 'completed',
                'resource_type' => $resourceType,
                'resource_id' => $resourceId,
            ]
        );
    }
}
