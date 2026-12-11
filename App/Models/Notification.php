<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Notification extends BaseModel
{
    public function upsert(array $data): int
    {
        $dedupeKey = trim((string) ($data['dedupe_key'] ?? ''));

        if ($dedupeKey === '') {
            return $this->create($data);
        }

        $prepared = $this->prepare($data);
        $existing = $this->findByDedupeKey((int) $data['chama_id'], $dedupeKey);

        if ($existing !== null && $this->matchesPreparedNotification($existing, $prepared)) {
            return (int) $existing['id'];
        }

        $this->execute(
            'INSERT INTO notifications (
                chama_id,
                member_id,
                recipient_user_id,
                recipient_role,
                type,
                channel,
                title,
                message,
                action_url,
                dedupe_key,
                payload_json,
                scheduled_for,
                sent_at,
                status
             ) VALUES (
                :chama_id,
                :member_id,
                :recipient_user_id,
                :recipient_role,
                :type,
                :channel,
                :title,
                :message,
                :action_url,
                :dedupe_key,
                :payload_json,
                :scheduled_for,
                :sent_at,
                :status
             )
             ON DUPLICATE KEY UPDATE
                title = VALUES(title),
                message = VALUES(message),
                action_url = VALUES(action_url),
                payload_json = VALUES(payload_json),
                scheduled_for = VALUES(scheduled_for),
                status = VALUES(status)',
            $prepared
        );

        $existing = $this->findByDedupeKey((int) $data['chama_id'], $dedupeKey);

        return $existing !== null ? (int) $existing['id'] : 0;
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO notifications (
                chama_id,
                member_id,
                recipient_user_id,
                recipient_role,
                type,
                channel,
                title,
                message,
                action_url,
                dedupe_key,
                payload_json,
                scheduled_for,
                sent_at,
                status
             ) VALUES (
                :chama_id,
                :member_id,
                :recipient_user_id,
                :recipient_role,
                :type,
                :channel,
                :title,
                :message,
                :action_url,
                :dedupe_key,
                :payload_json,
                :scheduled_for,
                :sent_at,
                :status
             )',
            $this->prepare($data)
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM notifications WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByDedupeKey(int $chamaId, string $dedupeKey): ?array
    {
        return $this->fetch(
            'SELECT * FROM notifications WHERE chama_id = :chama_id AND dedupe_key = :dedupe_key LIMIT 1',
            [
                'chama_id' => $chamaId,
                'dedupe_key' => $dedupeKey,
            ]
        );
    }

    public function listForAdmin(int $chamaId, ?int $userId = null, int $limit = 80): array
    {
        $params = ['chama_id' => $chamaId];
        $deletionFilter = '';

        if ($userId !== null) {
            $deletionFilter = 'AND NOT EXISTS (
                SELECT 1
                FROM notification_deletions nd
                WHERE nd.notification_id = n.id
                AND nd.user_id = :viewer_user_id
            )';
            $params['viewer_user_id'] = $userId;
        }

        return $this->fetchAll(
            'SELECT n.*, m.full_name
             FROM notifications n
             LEFT JOIN members m ON m.id = n.member_id
             WHERE n.chama_id = :chama_id
             AND COALESCE(n.recipient_role, "official") IN ("official", "all")
             ' . $deletionFilter . '
             ORDER BY n.created_at DESC, n.id DESC
             LIMIT ' . (int) $limit,
            $params
        );
    }

    public function listForMember(int $chamaId, int $memberId, ?int $userId = null, int $limit = 80): array
    {
        $params = [
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ];
        $sql = 'SELECT n.*, m.full_name
                FROM notifications n
                LEFT JOIN members m ON m.id = n.member_id
                WHERE n.chama_id = :chama_id
                AND (
                    (COALESCE(n.recipient_role, "member") IN ("member", "all") AND n.member_id = :member_id)
                    OR (n.recipient_role = "all" AND n.member_id IS NULL AND n.recipient_user_id IS NULL)';

        if ($userId !== null) {
            $sql .= ' OR (COALESCE(n.recipient_role, "member") IN ("member", "all") AND n.recipient_user_id = :recipient_user_id)';
            $params['recipient_user_id'] = $userId;
        }

        $sql .= ' )
                AND NOT EXISTS (
                    SELECT 1
                    FROM notification_deletions nd
                    WHERE nd.notification_id = n.id';

        if ($userId !== null) {
            $sql .= ' AND nd.user_id = :deleted_by_user_id';
            $params['deleted_by_user_id'] = $userId;
        } else {
            $sql .= ' AND nd.user_id = 0';
        }

        $sql .= ' )
                ORDER BY n.created_at DESC, n.id DESC
                LIMIT ' . (int) $limit;

        return $this->fetchAll($sql, $params);
    }

    public function unreadCountForAdmin(int $chamaId, ?int $userId = null): int
    {
        $params = ['chama_id' => $chamaId];
        $deletionFilter = '';

        if ($userId !== null) {
            $deletionFilter = 'AND NOT EXISTS (
                SELECT 1
                FROM notification_deletions nd
                WHERE nd.notification_id = notifications.id
                AND nd.user_id = :viewer_user_id
            )';
            $params['viewer_user_id'] = $userId;
        }

        $row = $this->fetch(
            'SELECT COUNT(*) AS aggregate
             FROM notifications
             WHERE chama_id = :chama_id
             AND COALESCE(recipient_role, "official") IN ("official", "all")
             AND read_at IS NULL
             ' . $deletionFilter,
            $params
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function unreadCountForMember(int $chamaId, int $memberId, ?int $userId = null): int
    {
        $params = [
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ];
        $sql = 'SELECT COUNT(*) AS aggregate
                FROM notifications
                WHERE chama_id = :chama_id
                AND read_at IS NULL
                AND (
                    (COALESCE(recipient_role, "member") IN ("member", "all") AND member_id = :member_id)
                    OR (recipient_role = "all" AND member_id IS NULL AND recipient_user_id IS NULL)';

        if ($userId !== null) {
            $sql .= ' OR (COALESCE(recipient_role, "member") IN ("member", "all") AND recipient_user_id = :recipient_user_id)';
            $params['recipient_user_id'] = $userId;
        }

        $sql .= ' )
                AND NOT EXISTS (
                    SELECT 1
                    FROM notification_deletions nd
                    WHERE nd.notification_id = notifications.id';

        if ($userId !== null) {
            $sql .= ' AND nd.user_id = :deleted_by_user_id';
            $params['deleted_by_user_id'] = $userId;
        } else {
            $sql .= ' AND nd.user_id = 0';
        }

        $sql .= ' )';
        $row = $this->fetch($sql, $params);

        return (int) ($row['aggregate'] ?? 0);
    }

    public function markRead(int $id, int $chamaId): bool
    {
        return $this->execute(
            'UPDATE notifications
             SET read_at = COALESCE(read_at, NOW())
             WHERE id = :id
             AND chama_id = :chama_id',
            [
                'id' => $id,
                'chama_id' => $chamaId,
            ]
        );
    }

    public function markAllReadForChama(int $chamaId): bool
    {
        return $this->execute(
            'UPDATE notifications
             SET read_at = COALESCE(read_at, NOW())
             WHERE chama_id = :chama_id
             AND COALESCE(recipient_role, "official") IN ("official", "all")
             AND read_at IS NULL',
            ['chama_id' => $chamaId]
        );
    }

    public function markAllReadForMember(int $chamaId, int $memberId, ?int $userId = null): bool
    {
        $params = [
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ];
        $sql = 'UPDATE notifications
                SET read_at = COALESCE(read_at, NOW())
                WHERE chama_id = :chama_id
                AND read_at IS NULL
                AND (
                    (COALESCE(recipient_role, "member") IN ("member", "all") AND member_id = :member_id)
                    OR (recipient_role = "all" AND member_id IS NULL AND recipient_user_id IS NULL)';

        if ($userId !== null) {
            $sql .= ' OR (COALESCE(recipient_role, "member") IN ("member", "all") AND recipient_user_id = :recipient_user_id)';
            $params['recipient_user_id'] = $userId;
        }

        $sql .= ' )';

        return $this->execute($sql, $params);
    }

    public function dismissForAdmin(int $id, int $chamaId, int $userId): bool
    {
        return $this->dismissVisibleNotification(
            $id,
            $chamaId,
            $userId,
            'SELECT id
             FROM notifications
             WHERE id = :id
             AND chama_id = :chama_id
             AND COALESCE(recipient_role, "official") IN ("official", "all")
             LIMIT 1',
            [
                'id' => $id,
                'chama_id' => $chamaId,
            ]
        );
    }

    public function dismissForMember(int $id, int $chamaId, int $memberId, int $userId): bool
    {
        return $this->dismissVisibleNotification(
            $id,
            $chamaId,
            $userId,
            'SELECT id
             FROM notifications
             WHERE id = :id
             AND chama_id = :chama_id
             AND (
                (COALESCE(recipient_role, "member") IN ("member", "all") AND member_id = :member_id)
                OR (recipient_role = "all" AND member_id IS NULL AND recipient_user_id IS NULL)
                OR (COALESCE(recipient_role, "member") IN ("member", "all") AND recipient_user_id = :recipient_user_id)
             )
             LIMIT 1',
            [
                'id' => $id,
                'chama_id' => $chamaId,
                'member_id' => $memberId,
                'recipient_user_id' => $userId,
            ]
        );
    }

    private function prepare(array $data): array
    {
        return [
            'chama_id' => $data['chama_id'],
            'member_id' => $data['member_id'] ?? null,
            'recipient_user_id' => $data['recipient_user_id'] ?? null,
            'recipient_role' => $data['recipient_role'] ?? (!empty($data['member_id']) ? 'member' : 'official'),
            'type' => $data['type'] ?? 'general',
            'channel' => $data['channel'] ?? 'in_app',
            'title' => $data['title'],
            'message' => $data['message'],
            'action_url' => $data['action_url'] ?? null,
            'dedupe_key' => trim((string) ($data['dedupe_key'] ?? '')) !== '' ? trim((string) $data['dedupe_key']) : null,
            'payload_json' => isset($data['payload']) ? json_encode($data['payload'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : ($data['payload_json'] ?? null),
            'scheduled_for' => $data['scheduled_for'] ?? null,
            'sent_at' => $data['sent_at'] ?? null,
            'status' => $data['status'] ?? 'pending',
        ];
    }

    private function matchesPreparedNotification(array $existing, array $prepared): bool
    {
        foreach (['title', 'message', 'action_url', 'payload_json', 'scheduled_for', 'status', 'recipient_role'] as $field) {
            $current = $existing[$field] ?? null;
            $next = $prepared[$field] ?? null;

            if (($current === null ? null : (string) $current) !== ($next === null ? null : (string) $next)) {
                return false;
            }
        }

        return true;
    }

    private function dismissVisibleNotification(int $id, int $chamaId, int $userId, string $visibleSql, array $visibleParams): bool
    {
        $visible = $this->fetch($visibleSql, $visibleParams);

        if ($visible === null) {
            return false;
        }

        return $this->execute(
            'INSERT INTO notification_deletions (notification_id, user_id, chama_id)
             VALUES (:notification_id, :user_id, :chama_id)
             ON DUPLICATE KEY UPDATE deleted_at = CURRENT_TIMESTAMP',
            [
                'notification_id' => $id,
                'user_id' => $userId,
                'chama_id' => $chamaId,
            ]
        );
    }
}
