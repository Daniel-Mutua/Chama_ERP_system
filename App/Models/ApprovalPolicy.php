<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ApprovalPolicy extends BaseModel
{
    public const ACTION_LABELS = [
        'loan_approval' => 'Loan approvals',
        'expense_posting' => 'Expense postings',
        'merry_go_round_payout' => 'Merry-go-round payouts',
    ];

    public function listByChama(int $chamaId): array
    {
        $policies = $this->fetchAll(
            'SELECT *
             FROM approval_policies
             WHERE chama_id = :chama_id
             ORDER BY action_type ASC',
            ['chama_id' => $chamaId]
        );
        $indexed = [];

        foreach ($policies as $policy) {
            $indexed[(string) $policy['action_type']] = $policy;
        }

        foreach (self::ACTION_LABELS as $actionType => $label) {
            if (!isset($indexed[$actionType])) {
                $indexed[$actionType] = [
                    'chama_id' => $chamaId,
                    'action_type' => $actionType,
                    'is_enabled' => 0,
                    'required_approvals' => 1,
                    'threshold_amount' => 0,
                ];
            }
        }

        return $indexed;
    }

    public function findForAction(int $chamaId, string $actionType): array
    {
        $policy = $this->fetch(
            'SELECT *
             FROM approval_policies
             WHERE chama_id = :chama_id
             AND action_type = :action_type
             LIMIT 1',
            [
                'chama_id' => $chamaId,
                'action_type' => $actionType,
            ]
        );

        return $policy ?? [
            'chama_id' => $chamaId,
            'action_type' => $actionType,
            'is_enabled' => 0,
            'required_approvals' => 1,
            'threshold_amount' => 0,
        ];
    }

    public function upsert(array $data): bool
    {
        return $this->execute(
            'INSERT INTO approval_policies (
                chama_id,
                action_type,
                is_enabled,
                required_approvals,
                threshold_amount,
                updated_by
             ) VALUES (
                :chama_id,
                :action_type,
                :is_enabled,
                :required_approvals,
                :threshold_amount,
                :updated_by
             )
             ON DUPLICATE KEY UPDATE
                is_enabled = VALUES(is_enabled),
                required_approvals = VALUES(required_approvals),
                threshold_amount = VALUES(threshold_amount),
                updated_by = VALUES(updated_by)',
            [
                'chama_id' => $data['chama_id'],
                'action_type' => $data['action_type'],
                'is_enabled' => !empty($data['is_enabled']) ? 1 : 0,
                'required_approvals' => max(1, min(5, (int) ($data['required_approvals'] ?? 1))),
                'threshold_amount' => max(0, (float) ($data['threshold_amount'] ?? 0)),
                'updated_by' => $data['updated_by'] ?? null,
            ]
        );
    }
}
