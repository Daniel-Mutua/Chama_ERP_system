<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ApprovalRequest extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO approval_requests (
                chama_id,
                action_type,
                subject_type,
                subject_id,
                amount,
                required_approvals,
                payload_json,
                status,
                requested_by
             ) VALUES (
                :chama_id,
                :action_type,
                :subject_type,
                :subject_id,
                :amount,
                :required_approvals,
                :payload_json,
                :status,
                :requested_by
             )',
            [
                'chama_id' => $data['chama_id'],
                'action_type' => $data['action_type'],
                'subject_type' => $data['subject_type'] ?? null,
                'subject_id' => $data['subject_id'] ?? null,
                'amount' => $data['amount'] ?? 0,
                'required_approvals' => $data['required_approvals'] ?? 1,
                'payload_json' => json_encode($data['payload'] ?? [], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'status' => $data['status'] ?? 'pending',
                'requested_by' => $data['requested_by'],
            ]
        );
    }

    public function find(int $id): ?array
    {
        $row = $this->fetch('SELECT * FROM approval_requests WHERE id = :id LIMIT 1', ['id' => $id]);

        return $row === null ? null : $this->hydrate($row);
    }

    public function findForUpdate(int $id): ?array
    {
        $row = $this->fetch('SELECT * FROM approval_requests WHERE id = :id LIMIT 1 FOR UPDATE', ['id' => $id]);

        return $row === null ? null : $this->hydrate($row);
    }

    public function findPendingBySubject(int $chamaId, string $actionType, string $subjectType, int $subjectId): ?array
    {
        $row = $this->fetch(
            "SELECT *
             FROM approval_requests
             WHERE chama_id = :chama_id
             AND action_type = :action_type
             AND subject_type = :subject_type
             AND subject_id = :subject_id
             AND status = 'pending'
             ORDER BY id DESC
             LIMIT 1",
            [
                'chama_id' => $chamaId,
                'action_type' => $actionType,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
            ]
        );

        return $row === null ? null : $this->hydrate($row);
    }

    public function listByChama(int $chamaId, ?string $status = null, int $limit = 80): array
    {
        $sql = 'SELECT ar.*,
                       u.first_name,
                       u.last_name,
                       COALESCE(approvals.approved_count, 0) AS approved_count,
                       COALESCE(rejections.rejected_count, 0) AS rejected_count
                FROM approval_requests ar
                LEFT JOIN users u ON u.id = ar.requested_by
                LEFT JOIN (
                    SELECT approval_request_id, COUNT(*) AS approved_count
                    FROM approval_actions
                    WHERE decision = "approve"
                    GROUP BY approval_request_id
                ) approvals ON approvals.approval_request_id = ar.id
                LEFT JOIN (
                    SELECT approval_request_id, COUNT(*) AS rejected_count
                    FROM approval_actions
                    WHERE decision = "reject"
                    GROUP BY approval_request_id
                ) rejections ON rejections.approval_request_id = ar.id
                WHERE ar.chama_id = :chama_id';
        $params = ['chama_id' => $chamaId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND ar.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' ORDER BY FIELD(ar.status, "pending", "approved", "executed", "rejected", "cancelled"), ar.created_at DESC, ar.id DESC
                  LIMIT ' . (int) $limit;
        $rows = $this->fetchAll($sql, $params);

        return array_map(fn (array $row): array => $this->hydrate($row), $rows);
    }

    public function addAction(int $approvalRequestId, int $userId, string $decision, string $comment = ''): bool
    {
        return $this->execute(
            'INSERT INTO approval_actions (approval_request_id, user_id, decision, comment)
             VALUES (:approval_request_id, :user_id, :decision, :comment)
             ON DUPLICATE KEY UPDATE
                decision = VALUES(decision),
                comment = VALUES(comment),
                created_at = CURRENT_TIMESTAMP',
            [
                'approval_request_id' => $approvalRequestId,
                'user_id' => $userId,
                'decision' => $decision,
                'comment' => trim($comment) !== '' ? trim($comment) : null,
            ]
        );
    }

    public function actions(int $approvalRequestId): array
    {
        return $this->fetchAll(
            'SELECT aa.*, u.first_name, u.last_name, u.email
             FROM approval_actions aa
             INNER JOIN users u ON u.id = aa.user_id
             WHERE aa.approval_request_id = :approval_request_id
             ORDER BY aa.created_at ASC, aa.id ASC',
            ['approval_request_id' => $approvalRequestId]
        );
    }

    public function approvedCount(int $approvalRequestId): int
    {
        $row = $this->fetch(
            'SELECT COUNT(*) AS aggregate
             FROM approval_actions
             WHERE approval_request_id = :approval_request_id
             AND decision = "approve"',
            ['approval_request_id' => $approvalRequestId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function markApproved(int $id): bool
    {
        return $this->execute(
            "UPDATE approval_requests SET status = 'approved' WHERE id = :id AND status = 'pending'",
            ['id' => $id]
        );
    }

    public function markExecuted(int $id, int $executedByUserId): bool
    {
        return $this->execute(
            "UPDATE approval_requests
             SET status = 'executed',
                 executed_by = :executed_by,
                 executed_at = NOW()
             WHERE id = :id
             AND status IN ('pending', 'approved')",
            [
                'id' => $id,
                'executed_by' => $executedByUserId,
            ]
        );
    }

    public function markRejected(int $id, string $reason): bool
    {
        return $this->execute(
            "UPDATE approval_requests
             SET status = 'rejected',
                 rejection_reason = :rejection_reason
             WHERE id = :id
             AND status = 'pending'",
            [
                'id' => $id,
                'rejection_reason' => trim($reason) !== '' ? trim($reason) : null,
            ]
        );
    }

    private function hydrate(array $row): array
    {
        $payload = json_decode((string) ($row['payload_json'] ?? ''), true);
        $row['payload'] = is_array($payload) ? $payload : [];

        return $row;
    }
}
