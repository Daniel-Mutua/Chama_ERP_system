<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Member;
use App\Models\MerryGoRound;
use RuntimeException;

final class MerryGoRoundService
{
    private IdempotencyService $idempotency;
    private ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->idempotency = new IdempotencyService();
        $this->activityLogs = new ActivityLogService();
    }

    public function createSlot(int $chamaId, int $createdByUserId, array $data): int
    {
        $memberId = (int) ($data['member_id'] ?? 0);
        $member = (new Member())->find($memberId);
        $cycleName = trim((string) ($data['cycle_name'] ?? ''));
        $payoutAmount = round((float) ($data['payout_amount'] ?? 0), 2);
        $payoutOrder = (int) ($data['payout_order'] ?? 0);
        $scheduledDate = trim((string) ($data['scheduled_payout_date'] ?? ''));

        if ($member === null || (int) $member['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected member does not belong to this chama.');
        }

        if ($cycleName === '') {
            throw new RuntimeException('Cycle name is required.');
        }

        if ($payoutAmount <= 0) {
            throw new RuntimeException('Payout amount must be greater than zero.');
        }

        if ($payoutOrder <= 0) {
            throw new RuntimeException('Payout order must be at least 1.');
        }

        if ($scheduledDate === '') {
            throw new RuntimeException('Scheduled payout date is required.');
        }

        $slotId = (new MerryGoRound())->create([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
            'cycle_name' => $cycleName,
            'payout_order' => $payoutOrder,
            'payout_amount' => $payoutAmount,
            'scheduled_payout_date' => $scheduledDate,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ]);

        $this->activityLogs->log([
            'chama_id' => $chamaId,
            'user_id' => $createdByUserId,
            'member_id' => $memberId,
            'category' => 'finance',
            'action' => 'merry_go_round_slot_created',
            'subject_type' => 'merry_go_round',
            'subject_id' => $slotId,
            'message' => 'Merry-go-round payout slot created.',
            'context' => [
                'cycle_name' => $cycleName,
                'payout_amount' => $payoutAmount,
            ],
        ]);

        return $slotId;
    }

    public function requestPayout(int $chamaId, int $slotId, int $paidByUserId, array $data): array
    {
        $payload = $this->normalizePayoutPayload($data);
        $slot = (new MerryGoRound())->find($slotId);

        if ($slot === null || (int) $slot['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected payout slot was not found in this chama.');
        }

        if (($slot['status'] ?? '') !== 'pending') {
            throw new RuntimeException('Only pending merry-go-round slots can be paid.');
        }

        $approvalService = new ApprovalService();
        $requiredApprovals = $approvalService->requiredApprovals($chamaId, 'merry_go_round_payout', (float) $slot['payout_amount']);

        if ($requiredApprovals > 1) {
            $approval = $approvalService->request(
                $chamaId,
                'merry_go_round_payout',
                'merry_go_round',
                $slotId,
                (float) $slot['payout_amount'],
                [
                    'slot_id' => $slotId,
                    'payout' => $payload,
                ],
                $paidByUserId,
                'Submitted merry-go-round payout for approval'
            );

            (new NotificationService())->notifyAdmins(
                $chamaId,
                'approval_required',
                'Merry-go-round payout approval required',
                'Payout for ' . format_money((float) $slot['payout_amount']) . ' needs another approval.',
                url('approvals'),
                'merry-approval-' . $slotId,
                ['approval_request_id' => (int) $approval['request']['id']]
            );

            return [
                'status' => 'pending_approval',
                'approval_request_id' => (int) $approval['request']['id'],
            ];
        }

        $this->payApproved($chamaId, $slotId, $paidByUserId, $payload);

        return ['status' => 'paid'];
    }

    public function payApproved(int $chamaId, int $slotId, int $paidByUserId, array $payload): void
    {
        Database::transaction(function () use ($chamaId, $slotId, $paidByUserId, $payload): void {
            $model = new MerryGoRound();
            $slot = $model->findForUpdate($slotId);

            if ($slot === null || (int) $slot['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected payout slot was not found in this chama.');
            }

            if (($slot['status'] ?? '') === 'paid') {
                return;
            }

            if (($slot['status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending merry-go-round slots can be paid.');
            }

            $member = (new Member())->find((int) $slot['member_id']);
            $idempotencyKey = $payload['idempotency_key'] ?? $this->resolveIdempotencyKey(null);

            $this->idempotency->execute(
                $chamaId,
                'merry_go_round_payout',
                $idempotencyKey,
                [
                    'slot_id' => $slotId,
                    'amount' => (float) $slot['payout_amount'],
                    'actual_payout_date' => $payload['actual_payout_date'],
                    'payment_method' => $payload['payment_method'],
                    'reference_no' => $payload['reference_no'],
                ],
                $paidByUserId,
                function () use ($chamaId, $slotId, $paidByUserId, $payload, $model, $slot, $member, $idempotencyKey): array {
                    $model->markPaid($slotId, [
                        'actual_payout_date' => $payload['actual_payout_date'],
                        'payment_method' => $payload['payment_method'],
                        'reference_no' => $payload['reference_no'],
                        'transaction_cost' => $payload['transaction_cost'],
                        'notes' => $payload['notes'],
                        'paid_by' => $paidByUserId,
                        'idempotency_key' => $idempotencyKey,
                    ]);

                    $ledgerId = (new AccountingService())->recordTransaction([
                        'chama_id' => $chamaId,
                        'member_id' => (int) $slot['member_id'],
                        'source_type' => 'merry_go_round_payout',
                        'source_id' => $slotId,
                        'entry_type' => 'debit',
                        'amount' => (float) $slot['payout_amount'],
                        'transaction_cost' => (float) $payload['transaction_cost'],
                        'description' => 'Merry-go-round payout to ' . ($member['full_name'] ?? 'member'),
                        'reference_code' => $payload['reference_no'],
                        'transaction_date' => $payload['actual_payout_date'] . ' 15:00:00',
                        'created_by' => $paidByUserId,
                    ]);

                    $this->activityLogs->log([
                        'chama_id' => $chamaId,
                        'user_id' => $paidByUserId,
                        'member_id' => (int) $slot['member_id'],
                        'category' => 'finance',
                        'action' => 'merry_go_round_paid',
                        'subject_type' => 'merry_go_round',
                        'subject_id' => $slotId,
                        'message' => 'Merry-go-round payout posted.',
                        'context' => [
                            'ledger_transaction_id' => $ledgerId,
                        ],
                    ]);

                    return [
                        'resource_type' => 'merry_go_round',
                        'resource_id' => $slotId,
                        'result' => $slotId,
                    ];
                }
            );
        });
    }

    public function skip(int $chamaId, int $slotId, int $userId, string $notes = ''): void
    {
        $slot = (new MerryGoRound())->find($slotId);

        if ($slot === null || (int) $slot['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected payout slot was not found in this chama.');
        }

        (new MerryGoRound())->markSkipped($slotId, trim($notes));
        $this->activityLogs->log([
            'chama_id' => $chamaId,
            'user_id' => $userId,
            'member_id' => (int) $slot['member_id'],
            'category' => 'finance',
            'action' => 'merry_go_round_skipped',
            'subject_type' => 'merry_go_round',
            'subject_id' => $slotId,
            'message' => 'Merry-go-round payout slot skipped.',
            'context' => ['notes' => trim($notes)],
        ]);
    }

    private function normalizePayoutPayload(array $data): array
    {
        $actualDate = trim((string) ($data['actual_payout_date'] ?? date('Y-m-d')));
        $paymentMethod = strtolower(trim((string) ($data['payment_method'] ?? 'mpesa')));
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);

        if ($actualDate === '') {
            throw new RuntimeException('Actual payout date is required.');
        }

        if (!in_array($paymentMethod, ['cash', 'mpesa', 'bank', 'cheque'], true)) {
            throw new RuntimeException('The selected payout method is invalid.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        return [
            'actual_payout_date' => $actualDate,
            'payment_method' => $paymentMethod,
            'reference_no' => trim((string) ($data['reference_no'] ?? '')) ?: null,
            'transaction_cost' => $transactionCost,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
            'idempotency_key' => $this->resolveIdempotencyKey($data['idempotency_key'] ?? null),
        ];
    }

    private function resolveIdempotencyKey(mixed $value): string
    {
        $key = trim((string) ($value ?? ''));

        if ($key !== '') {
            return $key;
        }

        return function_exists('generate_idempotency_key')
            ? generate_idempotency_key()
            : bin2hex(random_bytes(18));
    }
}
