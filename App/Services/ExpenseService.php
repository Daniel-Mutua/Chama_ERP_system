<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Expense;
use RuntimeException;

final class ExpenseService
{
    private IdempotencyService $idempotency;
    private ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->idempotency = new IdempotencyService();
        $this->activityLogs = new ActivityLogService();
    }

    public function record(int $chamaId, int $recordedByUserId, array $data): array
    {
        $payload = $this->normalizePayload($data);
        $approvalService = new ApprovalService();
        $requiredApprovals = $approvalService->requiredApprovals($chamaId, 'expense_posting', (float) $payload['amount']);

        if ($requiredApprovals > 1) {
            return $this->recordPending($chamaId, $recordedByUserId, $payload, $approvalService);
        }

        $expenseId = Database::transaction(function () use ($chamaId, $recordedByUserId, $payload): int {
            return $this->idempotency->execute(
                $chamaId,
                'expense_posting',
                $payload['idempotency_key'],
                [
                    'expense_date' => $payload['expense_date'],
                    'category' => $payload['category'],
                    'amount' => $payload['amount'],
                    'transaction_cost' => $payload['transaction_cost'],
                    'payment_method' => $payload['payment_method'],
                    'reference_no' => $payload['reference_no'],
                ],
                $recordedByUserId,
                function () use ($chamaId, $recordedByUserId, $payload): array {
                    $expenseId = (new Expense())->create([
                        'chama_id' => $chamaId,
                        'expense_date' => $payload['expense_date'],
                        'category' => $payload['category'],
                        'amount' => $payload['amount'],
                        'transaction_cost' => $payload['transaction_cost'],
                        'description' => $payload['description'],
                        'payment_method' => $payload['payment_method'],
                        'reference_no' => $payload['reference_no'],
                        'idempotency_key' => $payload['idempotency_key'],
                        'approval_status' => 'posted',
                        'posted_at' => date('Y-m-d H:i:s'),
                        'recorded_by' => $recordedByUserId,
                        'approved_by' => $recordedByUserId,
                    ]);

                    $ledgerId = $this->postLedger($chamaId, $expenseId, $recordedByUserId, $payload);

                    $this->logExpense($chamaId, $recordedByUserId, $expenseId, 'expense_posted', 'Expense posted successfully.', [
                        'ledger_transaction_id' => $ledgerId,
                        'amount' => $payload['amount'],
                    ]);

                    return [
                        'resource_type' => 'expense',
                        'resource_id' => $expenseId,
                        'result' => $expenseId,
                    ];
                }
            );
        });

        return [
            'status' => 'posted',
            'expense_id' => $expenseId,
        ];
    }

    public function postPending(int $chamaId, int $expenseId, int $approvedByUserId): void
    {
        Database::transaction(function () use ($chamaId, $expenseId, $approvedByUserId): void {
            $expenseModel = new Expense();
            $expense = $expenseModel->findForUpdate($expenseId);

            if ($expense === null || (int) $expense['chama_id'] !== $chamaId) {
                throw new RuntimeException('The selected expense was not found in this chama.');
            }

            if ((string) ($expense['approval_status'] ?? '') === 'posted') {
                return;
            }

            if ((string) ($expense['approval_status'] ?? '') !== 'pending') {
                throw new RuntimeException('Only pending expenses can be posted after approval.');
            }

            $expenseModel->markPosted($expenseId, $approvedByUserId);
            $ledgerId = $this->postLedger($chamaId, $expenseId, $approvedByUserId, [
                'expense_date' => (string) $expense['expense_date'],
                'category' => (string) $expense['category'],
                'amount' => (float) $expense['amount'],
                'transaction_cost' => (float) ($expense['transaction_cost'] ?? 0),
                'description' => (string) $expense['description'],
                'payment_method' => (string) ($expense['payment_method'] ?? 'mpesa'),
                'reference_no' => $expense['reference_no'] ?? null,
            ]);

            $this->logExpense($chamaId, $approvedByUserId, $expenseId, 'expense_approved_posted', 'Approved expense posted to the ledger.', [
                'ledger_transaction_id' => $ledgerId,
            ]);
        });
    }

    public function rejectPending(int $chamaId, int $expenseId, int $rejectedByUserId, string $reason): void
    {
        $expenseModel = new Expense();
        $expense = $expenseModel->find($expenseId);

        if ($expense === null || (int) $expense['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected expense was not found in this chama.');
        }

        if ((string) ($expense['approval_status'] ?? '') === 'pending') {
            $expenseModel->markRejected($expenseId);
            $this->logExpense($chamaId, $rejectedByUserId, $expenseId, 'expense_rejected', 'Pending expense rejected.', [
                'reason' => $reason,
            ]);
        }
    }

    private function recordPending(int $chamaId, int $recordedByUserId, array $payload, ApprovalService $approvalService): array
    {
        $expenseId = Database::transaction(function () use ($chamaId, $recordedByUserId, $payload, $approvalService): int {
            return $this->idempotency->execute(
                $chamaId,
                'expense_approval_request',
                $payload['idempotency_key'],
                [
                    'expense_date' => $payload['expense_date'],
                    'category' => $payload['category'],
                    'amount' => $payload['amount'],
                    'transaction_cost' => $payload['transaction_cost'],
                    'payment_method' => $payload['payment_method'],
                    'reference_no' => $payload['reference_no'],
                ],
                $recordedByUserId,
                function () use ($chamaId, $recordedByUserId, $payload, $approvalService): array {
                    $expenseId = (new Expense())->create([
                        'chama_id' => $chamaId,
                        'expense_date' => $payload['expense_date'],
                        'category' => $payload['category'],
                        'amount' => $payload['amount'],
                        'transaction_cost' => $payload['transaction_cost'],
                        'description' => $payload['description'],
                        'payment_method' => $payload['payment_method'],
                        'reference_no' => $payload['reference_no'],
                        'idempotency_key' => $payload['idempotency_key'],
                        'approval_status' => 'pending',
                        'recorded_by' => $recordedByUserId,
                    ]);

                    $approval = $approvalService->request(
                        $chamaId,
                        'expense_posting',
                        'expense',
                        $expenseId,
                        (float) $payload['amount'],
                        ['expense_id' => $expenseId],
                        $recordedByUserId,
                        'Submitted expense for approval'
                    );

                    (new NotificationService())->notifyAdmins(
                        $chamaId,
                        'approval_required',
                        'Expense approval required',
                        'Expense "' . $payload['category'] . '" for ' . format_money((float) $payload['amount']) . ' needs another approval.',
                        url('approvals'),
                        'expense-approval-' . $expenseId,
                        ['approval_request_id' => (int) $approval['request']['id']]
                    );

                    $this->logExpense($chamaId, $recordedByUserId, $expenseId, 'expense_pending_approval', 'Expense queued for approval.', [
                        'approval_request_id' => (int) $approval['request']['id'],
                    ]);

                    return [
                        'resource_type' => 'expense',
                        'resource_id' => $expenseId,
                        'result' => $expenseId,
                    ];
                }
            );
        });

        return [
            'status' => 'pending',
            'expense_id' => $expenseId,
        ];
    }

    private function postLedger(int $chamaId, int $expenseId, int $userId, array $payload): int
    {
        return (new AccountingService())->recordTransaction([
            'chama_id' => $chamaId,
            'member_id' => null,
            'source_type' => 'expense',
            'source_id' => $expenseId,
            'entry_type' => 'debit',
            'amount' => (float) $payload['amount'],
            'transaction_cost' => (float) ($payload['transaction_cost'] ?? 0),
            'description' => 'Expense: ' . $payload['category'],
            'reference_code' => $payload['reference_no'] ?? null,
            'transaction_date' => $payload['expense_date'] . ' 14:00:00',
            'created_by' => $userId,
        ]);
    }

    private function normalizePayload(array $data): array
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);
        $transactionCost = round((float) ($data['transaction_cost'] ?? 0), 2);
        $expenseDate = trim((string) ($data['expense_date'] ?? ''));
        $category = trim((string) ($data['category'] ?? ''));
        $description = trim((string) ($data['description'] ?? ''));
        $paymentMethod = strtolower(trim((string) ($data['payment_method'] ?? 'mpesa')));

        if ($amount <= 0) {
            throw new RuntimeException('Expense amount must be greater than zero.');
        }

        if ($transactionCost < 0) {
            throw new RuntimeException('Transaction cost cannot be negative.');
        }

        if ($expenseDate === '') {
            throw new RuntimeException('Expense date is required.');
        }

        if ($category === '') {
            throw new RuntimeException('Expense category is required.');
        }

        if ($description === '') {
            throw new RuntimeException('Expense description is required.');
        }

        if (!in_array($paymentMethod, ['cash', 'mpesa', 'bank', 'cheque'], true)) {
            throw new RuntimeException('The selected payment method is invalid.');
        }

        return [
            'amount' => $amount,
            'transaction_cost' => $transactionCost,
            'expense_date' => $expenseDate,
            'category' => $category,
            'description' => $description,
            'payment_method' => $paymentMethod,
            'reference_no' => trim((string) ($data['reference_no'] ?? '')) ?: null,
            'idempotency_key' => $this->resolveIdempotencyKey($data['idempotency_key'] ?? null),
        ];
    }

    private function logExpense(int $chamaId, int $userId, int $expenseId, string $action, string $message, array $context = []): void
    {
        $this->activityLogs->log([
            'chama_id' => $chamaId,
            'user_id' => $userId,
            'category' => 'finance',
            'action' => $action,
            'subject_type' => 'expense',
            'subject_id' => $expenseId,
            'message' => $message,
            'context' => $context,
        ]);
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
