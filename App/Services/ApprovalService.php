<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\ApprovalPolicy;
use App\Models\ApprovalRequest;
use RuntimeException;

final class ApprovalService
{
    private ApprovalPolicy $policies;
    private ApprovalRequest $requests;

    public function __construct()
    {
        $this->policies = new ApprovalPolicy();
        $this->requests = new ApprovalRequest();
    }

    public function policies(int $chamaId): array
    {
        return $this->policies->listByChama($chamaId);
    }

    public function savePolicy(int $chamaId, string $actionType, array $data, int $updatedByUserId): void
    {
        if (!isset(ApprovalPolicy::ACTION_LABELS[$actionType])) {
            throw new RuntimeException('Unknown approval policy type.');
        }

        $this->policies->upsert([
            'chama_id' => $chamaId,
            'action_type' => $actionType,
            'is_enabled' => !empty($data['is_enabled']),
            'required_approvals' => $data['required_approvals'] ?? 1,
            'threshold_amount' => $data['threshold_amount'] ?? 0,
            'updated_by' => $updatedByUserId,
        ]);
    }

    public function requiredApprovals(int $chamaId, string $actionType, float $amount): int
    {
        $policy = $this->policies->findForAction($chamaId, $actionType);

        if (empty($policy['is_enabled'])) {
            return 1;
        }

        if ($amount + 0.009 < (float) ($policy['threshold_amount'] ?? 0)) {
            return 1;
        }

        return max(1, min(5, (int) ($policy['required_approvals'] ?? 1)));
    }

    public function needsApproval(int $chamaId, string $actionType, float $amount): bool
    {
        return $this->requiredApprovals($chamaId, $actionType, $amount) > 1;
    }

    public function request(
        int $chamaId,
        string $actionType,
        string $subjectType,
        ?int $subjectId,
        float $amount,
        array $payload,
        int $requestedByUserId,
        string $comment = ''
    ): array {
        $requiredApprovals = $this->requiredApprovals($chamaId, $actionType, $amount);

        return Database::transaction(function () use ($chamaId, $actionType, $subjectType, $subjectId, $amount, $payload, $requestedByUserId, $comment, $requiredApprovals): array {
            $request = null;

            if ($subjectId !== null) {
                $request = $this->requests->findPendingBySubject($chamaId, $actionType, $subjectType, $subjectId);
            }

            if ($request === null) {
                $requestId = $this->requests->create([
                    'chama_id' => $chamaId,
                    'action_type' => $actionType,
                    'subject_type' => $subjectType,
                    'subject_id' => $subjectId,
                    'amount' => $amount,
                    'required_approvals' => $requiredApprovals,
                    'payload' => $payload,
                    'requested_by' => $requestedByUserId,
                ]);
                $request = $this->requests->findForUpdate($requestId);
            }

            if ($request === null) {
                throw new RuntimeException('Unable to create the approval request.');
            }

            $this->requests->addAction((int) $request['id'], $requestedByUserId, 'approve', $comment);
            $approvedCount = $this->requests->approvedCount((int) $request['id']);

            if ($approvedCount >= (int) $request['required_approvals']) {
                $this->requests->markApproved((int) $request['id']);
                $request = $this->requests->find((int) $request['id']);
            }

            return [
                'request' => $request,
                'approved_count' => $approvedCount,
                'required_approvals' => (int) $request['required_approvals'],
                'ready' => $approvedCount >= (int) $request['required_approvals'],
            ];
        });
    }

    public function approve(int $approvalRequestId, int $userId, string $comment = ''): array
    {
        return Database::transaction(function () use ($approvalRequestId, $userId, $comment): array {
            $request = $this->requests->findForUpdate($approvalRequestId);

            if ($request === null) {
                throw new RuntimeException('Approval request not found.');
            }

            if (($request['status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending approval requests can be approved.');
            }

            $this->requests->addAction($approvalRequestId, $userId, 'approve', $comment);
            $approvedCount = $this->requests->approvedCount($approvalRequestId);

            if ($approvedCount >= (int) $request['required_approvals']) {
                $this->requests->markApproved($approvalRequestId);
                $request = $this->requests->find($approvalRequestId) ?? $request;
            }

            return [
                'request' => $request,
                'approved_count' => $approvedCount,
                'required_approvals' => (int) $request['required_approvals'],
                'ready' => $approvedCount >= (int) $request['required_approvals'],
            ];
        });
    }

    public function reject(int $approvalRequestId, int $userId, string $reason): array
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new RuntimeException('A rejection reason is required.');
        }

        return Database::transaction(function () use ($approvalRequestId, $userId, $reason): array {
            $request = $this->requests->findForUpdate($approvalRequestId);

            if ($request === null) {
                throw new RuntimeException('Approval request not found.');
            }

            if (($request['status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending approval requests can be rejected.');
            }

            $this->requests->addAction($approvalRequestId, $userId, 'reject', $reason);
            $this->requests->markRejected($approvalRequestId, $reason);

            return $this->requests->find($approvalRequestId) ?? $request;
        });
    }

    public function markExecuted(int $approvalRequestId, int $executedByUserId): void
    {
        $this->requests->markExecuted($approvalRequestId, $executedByUserId);
    }

    public function listByChama(int $chamaId, ?string $status = null): array
    {
        $requests = $this->requests->listByChama($chamaId, $status);

        foreach ($requests as &$request) {
            $request['actions'] = $this->requests->actions((int) $request['id']);
        }

        return $requests;
    }
}
