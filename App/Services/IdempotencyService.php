<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\IdempotencyConflictException;
use App\Models\IdempotencyKey;
use RuntimeException;

final class IdempotencyService
{
    private IdempotencyKey $idempotencyKeys;

    public function __construct()
    {
        $this->idempotencyKeys = new IdempotencyKey();
    }

    public function execute(
        int $chamaId,
        string $operationType,
        string $idempotencyKey,
        array $requestPayload,
        ?int $createdBy,
        callable $callback,
        ?callable $replayResolver = null
    ): mixed {
        $fingerprint = $this->fingerprint($requestPayload);
        $existing = $this->idempotencyKeys->findForUpdate($chamaId, $operationType, $idempotencyKey);

        if ($existing !== null) {
            if ((string) $existing['request_fingerprint'] !== $fingerprint) {
                throw new IdempotencyConflictException('This idempotency key has already been used with a different request payload.');
            }

            if ((string) $existing['status'] === 'completed' && !empty($existing['resource_id'])) {
                if ($replayResolver !== null) {
                    return $replayResolver($existing);
                }

                return (int) $existing['resource_id'];
            }

            throw new RuntimeException('This transaction is already being processed. Please wait for the current request to complete.');
        }

        $registryId = $this->idempotencyKeys->create([
            'chama_id' => $chamaId,
            'operation_type' => $operationType,
            'idempotency_key' => $idempotencyKey,
            'request_fingerprint' => $fingerprint,
            'created_by' => $createdBy,
        ]);

        $result = $callback();
        $resourceType = $operationType;
        $resourceId = null;

        if (is_array($result) && array_key_exists('resource_id', $result)) {
            $resourceType = (string) ($result['resource_type'] ?? $resourceType);
            $resourceId = (int) $result['resource_id'];
            $result = $result['result'] ?? $resourceId;
        } elseif (is_int($result)) {
            $resourceId = $result;
        }

        if ($resourceId !== null && $resourceId > 0) {
            $this->idempotencyKeys->complete($registryId, $resourceType, $resourceId);
        }

        return $result;
    }

    private function fingerprint(array $payload): string
    {
        return hash('sha256', json_encode($this->normalize($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private function normalize(array $payload): array
    {
        ksort($payload);

        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $payload[$key] = $this->normalize($value);
                continue;
            }

            if (is_bool($value)) {
                $payload[$key] = $value ? 1 : 0;
                continue;
            }

            if (is_float($value)) {
                $payload[$key] = round($value, 2);
                continue;
            }

            if ($value === null) {
                $payload[$key] = null;
                continue;
            }

            $payload[$key] = trim((string) $value);
        }

        return $payload;
    }
}
