<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class DarajaTransaction extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO daraja_transactions (
                chama_id,
                member_id,
                contribution_id,
                category,
                operation,
                local_reference,
                merchant_request_id,
                checkout_request_id,
                conversation_id,
                originator_conversation_id,
                transaction_receipt,
                phone_number,
                amount,
                account_reference,
                transaction_desc,
                request_payload,
                context_payload,
                response_payload,
                callback_payload,
                status,
                reconciliation_status,
                reconciliation_note,
                reconciled_by,
                reconciled_at,
                result_code,
                result_desc,
                completed_at,
                created_by
            ) VALUES (
                :chama_id,
                :member_id,
                :contribution_id,
                :category,
                :operation,
                :local_reference,
                :merchant_request_id,
                :checkout_request_id,
                :conversation_id,
                :originator_conversation_id,
                :transaction_receipt,
                :phone_number,
                :amount,
                :account_reference,
                :transaction_desc,
                :request_payload,
                :context_payload,
                :response_payload,
                :callback_payload,
                :status,
                :reconciliation_status,
                :reconciliation_note,
                :reconciled_by,
                :reconciled_at,
                :result_code,
                :result_desc,
                :completed_at,
                :created_by
            )',
            $this->prepare($data)
        );
    }

    public function update(int $id, array $data): bool
    {
        if ($data === []) {
            return true;
        }

        $allowed = [
            'chama_id',
            'member_id',
            'contribution_id',
            'category',
            'operation',
            'local_reference',
            'merchant_request_id',
            'checkout_request_id',
            'conversation_id',
            'originator_conversation_id',
            'transaction_receipt',
            'phone_number',
            'amount',
            'account_reference',
            'transaction_desc',
            'request_payload',
            'context_payload',
            'response_payload',
            'callback_payload',
            'status',
            'reconciliation_status',
            'reconciliation_note',
            'reconciled_by',
            'reconciled_at',
            'result_code',
            'result_desc',
            'completed_at',
            'created_by',
        ];

        $set = [];
        $params = ['id' => $id];

        foreach ($allowed as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }

            $set[] = $field . ' = :' . $field;
            $params[$field] = $this->normalizeValue($field, $data[$field]);
        }

        if ($set === []) {
            return true;
        }

        $sql = 'UPDATE daraja_transactions SET ' . implode(', ', $set) . ' WHERE id = :id';

        return $this->execute($sql, $params);
    }

    public function find(int $id): ?array
    {
        $row = $this->fetch('SELECT * FROM daraja_transactions WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row === null ? null : $this->hydrate($row);
    }

    public function findForUpdate(int $id): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => $id]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByCheckoutRequestId(string $checkoutRequestId): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE checkout_request_id = :checkout_request_id LIMIT 1',
            ['checkout_request_id' => $checkoutRequestId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByCheckoutRequestIdForUpdate(string $checkoutRequestId): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE checkout_request_id = :checkout_request_id LIMIT 1 FOR UPDATE',
            ['checkout_request_id' => $checkoutRequestId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByMerchantRequestId(string $merchantRequestId): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE merchant_request_id = :merchant_request_id LIMIT 1',
            ['merchant_request_id' => $merchantRequestId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByMerchantRequestIdForUpdate(string $merchantRequestId): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE merchant_request_id = :merchant_request_id LIMIT 1 FOR UPDATE',
            ['merchant_request_id' => $merchantRequestId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByConversationId(string $conversationId): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE conversation_id = :conversation_id LIMIT 1',
            ['conversation_id' => $conversationId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByOriginatorConversationId(string $originatorConversationId): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE originator_conversation_id = :originator_conversation_id LIMIT 1',
            ['originator_conversation_id' => $originatorConversationId]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByTransactionReceipt(string $transactionReceipt): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE transaction_receipt = :transaction_receipt LIMIT 1',
            ['transaction_receipt' => $transactionReceipt]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function findByTransactionReceiptForUpdate(string $transactionReceipt): ?array
    {
        $row = $this->fetch(
            'SELECT * FROM daraja_transactions WHERE transaction_receipt = :transaction_receipt LIMIT 1 FOR UPDATE',
            ['transaction_receipt' => $transactionReceipt]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function listByChama(int $chamaId, int $limit = 20): array
    {
        $rows = $this->fetchAll(
            'SELECT dt.*, m.full_name
             FROM daraja_transactions dt
             LEFT JOIN members m ON m.id = dt.member_id
             WHERE dt.chama_id = :chama_id
             ORDER BY dt.created_at DESC, dt.id DESC
             LIMIT ' . (int) $limit,
            ['chama_id' => $chamaId]
        );

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function listUnmatchedByChama(int $chamaId, int $limit = 20): array
    {
        $rows = $this->fetchAll(
            "SELECT dt.*, m.full_name
             FROM daraja_transactions dt
             LEFT JOIN members m ON m.id = dt.member_id
             WHERE dt.chama_id = :chama_id
             AND dt.category = 'contribution'
             AND dt.status = 'success'
             AND dt.reconciliation_status = 'unmatched'
             ORDER BY dt.completed_at DESC, dt.created_at DESC, dt.id DESC
             LIMIT " . (int) $limit,
            ['chama_id' => $chamaId]
        );

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function listByMember(int $chamaId, int $memberId, int $limit = 10): array
    {
        $rows = $this->fetchAll(
            'SELECT *
             FROM daraja_transactions
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             ORDER BY created_at DESC, id DESC
             LIMIT ' . (int) $limit,
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function listRecent(int $limit = 20): array
    {
        $rows = $this->fetchAll(
            'SELECT dt.*, m.full_name
             FROM daraja_transactions dt
             LEFT JOIN members m ON m.id = dt.member_id
             ORDER BY dt.created_at DESC, dt.id DESC
             LIMIT ' . (int) $limit
        );

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function searchLogs(?int $chamaId, array $filters = [], int $limit = 50): array
    {
        $sql = 'SELECT dt.*, m.full_name
                FROM daraja_transactions dt
                LEFT JOIN members m ON m.id = dt.member_id
                WHERE 1 = 1';
        $params = [];

        if ($chamaId !== null) {
            $sql .= ' AND dt.chama_id = :chama_id';
            $params['chama_id'] = $chamaId;
        }

        if (!empty($filters['status'])) {
            $sql .= ' AND dt.status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['operation'])) {
            $sql .= ' AND dt.operation = :operation';
            $params['operation'] = $filters['operation'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (
                dt.local_reference LIKE :search
                OR dt.checkout_request_id LIKE :search
                OR dt.merchant_request_id LIKE :search
                OR dt.transaction_receipt LIKE :search
                OR dt.phone_number LIKE :search
                OR dt.account_reference LIKE :search
                OR dt.result_desc LIKE :search
                OR m.full_name LIKE :search
            )';
            $params['search'] = '%' . trim((string) $filters['search']) . '%';
        }

        $sql .= ' ORDER BY dt.created_at DESC, dt.id DESC LIMIT ' . (int) $limit;
        $rows = $this->fetchAll($sql, $params);

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function statusCounts(?int $chamaId): array
    {
        $sql = 'SELECT status, COUNT(*) AS aggregate FROM daraja_transactions WHERE 1 = 1';
        $params = [];

        if ($chamaId !== null) {
            $sql .= ' AND chama_id = :chama_id';
            $params['chama_id'] = $chamaId;
        }

        $sql .= ' GROUP BY status';
        $rows = $this->fetchAll($sql, $params);
        $counts = [
            'success' => 0,
            'pending' => 0,
            'failed' => 0,
            'processing' => 0,
            'draft' => 0,
            'total' => 0,
        ];

        foreach ($rows as $row) {
            $status = (string) ($row['status'] ?? '');
            $aggregate = (int) ($row['aggregate'] ?? 0);
            $counts[$status] = $aggregate;
            $counts['total'] += $aggregate;
        }

        return $counts;
    }

    private function prepare(array $data): array
    {
        $fields = [
            'chama_id' => null,
            'member_id' => null,
            'contribution_id' => null,
            'category' => 'general',
            'operation' => '',
            'local_reference' => '',
            'merchant_request_id' => null,
            'checkout_request_id' => null,
            'conversation_id' => null,
            'originator_conversation_id' => null,
            'transaction_receipt' => null,
            'phone_number' => null,
            'amount' => null,
            'account_reference' => null,
            'transaction_desc' => null,
            'request_payload' => null,
            'context_payload' => null,
            'response_payload' => null,
            'callback_payload' => null,
            'status' => 'pending',
            'reconciliation_status' => 'matched',
            'reconciliation_note' => null,
            'reconciled_by' => null,
            'reconciled_at' => null,
            'result_code' => null,
            'result_desc' => null,
            'completed_at' => null,
            'created_by' => null,
        ];

        $payload = [];

        foreach ($fields as $field => $default) {
            $payload[$field] = $this->normalizeValue($field, $data[$field] ?? $default);
        }

        return $payload;
    }

    private function normalizeValue(string $field, mixed $value): mixed
    {
        if (in_array($field, ['request_payload', 'context_payload', 'response_payload', 'callback_payload'], true)) {
            if ($value === null || $value === '') {
                return null;
            }

            return is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        }

        if ($value === '') {
            return null;
        }

        return $value;
    }

    private function hydrate(array $row): array
    {
        foreach (['request_payload', 'context_payload', 'response_payload', 'callback_payload'] as $field) {
            if (!isset($row[$field]) || $row[$field] === null || $row[$field] === '') {
                $row[$field] = null;
                continue;
            }

            $decoded = json_decode((string) $row[$field], true);
            $row[$field] = is_array($decoded) ? $decoded : $row[$field];
        }

        return $row;
    }
}
