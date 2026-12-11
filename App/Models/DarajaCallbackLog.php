<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class DarajaCallbackLog extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO daraja_callback_logs (daraja_transaction_id, event_source, event_type, payload, processed)
             VALUES (:daraja_transaction_id, :event_source, :event_type, :payload, :processed)',
            [
                'daraja_transaction_id' => $data['daraja_transaction_id'] ?? null,
                'event_source' => $data['event_source'],
                'event_type' => $data['event_type'],
                'payload' => is_string($data['payload']) ? $data['payload'] : json_encode($data['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'processed' => !empty($data['processed']) ? 1 : 0,
            ]
        );
    }

    public function listForLogs(?int $chamaId, array $filters = [], int $limit = 60): array
    {
        $sql = 'SELECT dcl.*,
                       dt.chama_id,
                       dt.operation,
                       dt.status AS transaction_status,
                       dt.local_reference,
                       dt.checkout_request_id,
                       dt.transaction_receipt,
                       m.full_name
                FROM daraja_callback_logs dcl
                LEFT JOIN daraja_transactions dt ON dt.id = dcl.daraja_transaction_id
                LEFT JOIN members m ON m.id = dt.member_id
                WHERE 1 = 1';
        $params = [];

        if ($chamaId !== null) {
            $sql .= ' AND (dt.chama_id = :chama_id OR dcl.daraja_transaction_id IS NULL)';
            $params['chama_id'] = $chamaId;
        }

        if (!empty($filters['event_type'])) {
            $sql .= ' AND dcl.event_type = :event_type';
            $params['event_type'] = $filters['event_type'];
        }

        if (array_key_exists('processed', $filters) && $filters['processed'] !== '' && $filters['processed'] !== null) {
            $sql .= ' AND dcl.processed = :processed';
            $params['processed'] = !empty($filters['processed']) ? 1 : 0;
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (
                dcl.event_type LIKE :search
                OR dt.operation LIKE :search
                OR dt.local_reference LIKE :search
                OR dt.checkout_request_id LIKE :search
                OR dt.transaction_receipt LIKE :search
                OR m.full_name LIKE :search
            )';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }

        $sql .= ' ORDER BY dcl.created_at DESC, dcl.id DESC LIMIT ' . (int) $limit;
        $rows = $this->fetchAll($sql, $params);

        return array_map(function (array $row): array {
            if (!isset($row['payload']) || $row['payload'] === null || $row['payload'] === '') {
                $row['payload'] = null;

                return $row;
            }

            $decoded = json_decode((string) $row['payload'], true);
            $row['payload'] = is_array($decoded) ? $decoded : $row['payload'];

            return $row;
        }, $rows);
    }

    public function countForLogs(?int $chamaId, ?string $eventType = null): int
    {
        $sql = 'SELECT COUNT(*) AS aggregate
                FROM daraja_callback_logs dcl
                LEFT JOIN daraja_transactions dt ON dt.id = dcl.daraja_transaction_id
                WHERE 1 = 1';
        $params = [];

        if ($chamaId !== null) {
            $sql .= ' AND (dt.chama_id = :chama_id OR dcl.daraja_transaction_id IS NULL)';
            $params['chama_id'] = $chamaId;
        }

        if ($eventType !== null && $eventType !== '') {
            $sql .= ' AND dcl.event_type = :event_type';
            $params['event_type'] = $eventType;
        }

        $row = $this->fetch($sql, $params);

        return (int) ($row['aggregate'] ?? 0);
    }
}
