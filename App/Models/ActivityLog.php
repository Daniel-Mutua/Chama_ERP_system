<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ActivityLog extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO activity_logs (chama_id, user_id, member_id, category, action, severity, subject_type, subject_id, request_id, ip_address, message, context_json)
             VALUES (:chama_id, :user_id, :member_id, :category, :action, :severity, :subject_type, :subject_id, :request_id, :ip_address, :message, :context_json)',
            [
                'chama_id' => $data['chama_id'] ?? null,
                'user_id' => $data['user_id'] ?? null,
                'member_id' => $data['member_id'] ?? null,
                'category' => $data['category'],
                'action' => $data['action'],
                'severity' => $data['severity'] ?? 'info',
                'subject_type' => $data['subject_type'] ?? null,
                'subject_id' => $data['subject_id'] ?? null,
                'request_id' => $data['request_id'] ?? null,
                'ip_address' => $data['ip_address'] ?? null,
                'message' => $data['message'],
                'context_json' => $data['context_json'] ?? null,
            ]
        );
    }

    public function listByChama(?int $chamaId, int $limit = 80): array
    {
        $sql = 'SELECT al.*, u.email AS user_email, m.full_name AS member_name
                FROM activity_logs al
                LEFT JOIN users u ON u.id = al.user_id
                LEFT JOIN members m ON m.id = al.member_id
                WHERE 1 = 1';
        $params = [];

        if ($chamaId !== null) {
            $sql .= ' AND al.chama_id = :chama_id';
            $params['chama_id'] = $chamaId;
        }

        $sql .= ' ORDER BY al.created_at DESC, al.id DESC LIMIT ' . (int) $limit;

        return $this->fetchAll($sql, $params);
    }
}
