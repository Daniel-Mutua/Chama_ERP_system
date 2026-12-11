<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Loan extends BaseModel
{
    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM loans WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch(
            'SELECT * FROM loans WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => $id]
        );
    }

    public function listByChama(int $chamaId, ?int $memberId = null, ?string $status = null): array
    {
        $sql = 'SELECT l.*, m.full_name,
                       COALESCE(r.total_repaid, 0) AS total_repaid,
                       CASE
                           WHEN l.status IN ("approved", "disbursed", "closed")
                               THEN GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0)
                           ELSE 0
                       END AS outstanding_balance
                FROM loans l
                INNER JOIN members m ON m.id = l.member_id
                LEFT JOIN (
                    SELECT loan_id, SUM(amount) AS total_repaid
                    FROM repayments
                    WHERE is_reversed = 0
                    GROUP BY loan_id
                ) r ON r.loan_id = l.id
                WHERE l.chama_id = :chama_id';
        $params = ['chama_id' => $chamaId];

        if ($memberId !== null) {
            $sql .= ' AND l.member_id = :member_id';
            $params['member_id'] = $memberId;
        }

        if ($status !== null && $status !== '') {
            $sql .= ' AND l.status = :status';
            $params['status'] = $status;
        } else {
            $sql .= " AND l.status <> 'reversed'";
        }

        $sql .= ' ORDER BY outstanding_balance DESC, l.total_payable DESC, l.applied_at DESC, l.id DESC';

        return $this->fetchAll($sql, $params);
    }

    public function countByChama(int $chamaId): int
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS aggregate
             FROM loans
             WHERE chama_id = :chama_id
             AND status <> 'reversed'",
            ['chama_id' => $chamaId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function sumPrincipalByChama(int $chamaId): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(principal_amount), 0) AS aggregate
             FROM loans
             WHERE chama_id = :chama_id
             AND status IN ('approved', 'disbursed', 'closed')",
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function principalOutstandingByChama(int $chamaId): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(
                GREATEST(l.principal_amount - COALESCE(r.total_repaid, 0), 0)
            ), 0) AS aggregate
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.status IN ('approved', 'disbursed', 'closed')",
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function principalOutstandingByMember(int $chamaId, int $memberId): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(
                GREATEST(l.principal_amount - COALESCE(r.total_repaid, 0), 0)
            ), 0) AS aggregate
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.member_id = :member_id
             AND l.status IN ('approved', 'disbursed', 'closed')",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function sumTotalPayableByChama(int $chamaId): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(total_payable), 0) AS aggregate
             FROM loans
             WHERE chama_id = :chama_id
             AND status IN ('approved', 'disbursed', 'closed')",
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO loans (
                chama_id,
                member_id,
                source_type,
                requested_amount,
                requested_due_date,
                request_note,
                decision_note,
                requested_by_user_id,
                principal_amount,
                interest_rate,
                total_payable,
                amount_approved,
                transaction_cost,
                payment_method,
                reference_no,
                request_idempotency_key,
                disbursement_idempotency_key,
                is_opening_balance,
                status,
                due_date,
                applied_at,
                approved_at,
                approved_by,
                reversal_transaction_id,
                reversal_reason,
                notes
             ) VALUES (
                :chama_id,
                :member_id,
                :source_type,
                :requested_amount,
                :requested_due_date,
                :request_note,
                :decision_note,
                :requested_by_user_id,
                :principal_amount,
                :interest_rate,
                :total_payable,
                :amount_approved,
                :transaction_cost,
                :payment_method,
                :reference_no,
                :request_idempotency_key,
                :disbursement_idempotency_key,
                :is_opening_balance,
                :status,
                :due_date,
                :applied_at,
                :approved_at,
                :approved_by,
                :reversal_transaction_id,
                :reversal_reason,
                :notes
             )',
            [
                'chama_id' => $data['chama_id'],
                'member_id' => $data['member_id'],
                'source_type' => $data['source_type'] ?? 'admin_direct',
                'requested_amount' => $data['requested_amount'] ?? null,
                'requested_due_date' => $data['requested_due_date'] ?? null,
                'request_note' => $data['request_note'] ?? null,
                'decision_note' => $data['decision_note'] ?? null,
                'requested_by_user_id' => $data['requested_by_user_id'] ?? null,
                'principal_amount' => $data['principal_amount'],
                'interest_rate' => $data['interest_rate'],
                'total_payable' => $data['total_payable'],
                'amount_approved' => $data['amount_approved'],
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'payment_method' => $data['payment_method'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'request_idempotency_key' => $data['request_idempotency_key'] ?? null,
                'disbursement_idempotency_key' => $data['disbursement_idempotency_key'] ?? null,
                'is_opening_balance' => $data['is_opening_balance'] ?? 0,
                'status' => $data['status'],
                'due_date' => $data['due_date'] ?? null,
                'applied_at' => $data['applied_at'],
                'approved_at' => $data['approved_at'] ?? null,
                'approved_by' => $data['approved_by'] ?? null,
                'reversal_transaction_id' => $data['reversal_transaction_id'] ?? null,
                'reversal_reason' => $data['reversal_reason'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]
        );
    }

    public function countActiveByChama(int $chamaId): int
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS aggregate
             FROM loans
             WHERE chama_id = :chama_id
             AND status IN ('approved', 'disbursed')",
            ['chama_id' => $chamaId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function outstandingBalanceByChama(int $chamaId): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(
                CASE
                    WHEN l.status IN ('approved', 'disbursed') THEN l.total_payable
                    ELSE 0
                END
                - COALESCE(r.total_repaid, 0)
            ), 0) AS aggregate
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.status <> 'reversed'",
            ['chama_id' => $chamaId]
        );

        return max(0, (float) ($row['aggregate'] ?? 0));
    }

    public function outstandingBalanceByLoan(int $loanId): float
    {
        $row = $this->fetch(
            "SELECT GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) AS aggregate
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.id = :loan_id
             LIMIT 1",
            ['loan_id' => $loanId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function updateStatus(int $id, string $status): bool
    {
        return $this->execute(
            'UPDATE loans SET status = :status WHERE id = :id',
            [
                'id' => $id,
                'status' => $status,
            ]
        );
    }

    public function markReversed(int $id, int $reversalTransactionId, string $reason): bool
    {
        return $this->execute(
            "UPDATE loans
             SET status = 'reversed',
                 reversal_transaction_id = :reversal_transaction_id,
                 reversal_reason = :reversal_reason
             WHERE id = :id
             AND status <> 'reversed'",
            [
                'id' => $id,
                'reversal_transaction_id' => $reversalTransactionId,
                'reversal_reason' => $reason,
            ]
        );
    }

    public function delete(int $id): bool
    {
        return $this->execute('DELETE FROM loans WHERE id = :id', ['id' => $id]);
    }

    public function hasRepayments(int $id): bool
    {
        return $this->hasActiveRepayments($id);
    }

    public function hasActiveRepayments(int $id): bool
    {
        $row = $this->fetch(
            'SELECT COUNT(*) AS aggregate
             FROM repayments
             WHERE loan_id = :loan_id
             AND is_reversed = 0',
            ['loan_id' => $id]
        );

        return (int) ($row['aggregate'] ?? 0) > 0;
    }

    public function countPendingByChama(int $chamaId): int
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS aggregate
             FROM loans
             WHERE chama_id = :chama_id
             AND source_type = 'member_request'
             AND status = 'pending'",
            ['chama_id' => $chamaId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function listPendingByChama(int $chamaId): array
    {
        return $this->fetchAll(
            "SELECT l.*, m.full_name,
                    COALESCE(r.total_repaid, 0) AS total_repaid,
                    0 AS outstanding_balance
             FROM loans l
             INNER JOIN members m ON m.id = l.member_id
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.source_type = 'member_request'
             AND l.status = 'pending'
             ORDER BY l.applied_at ASC, l.id ASC",
            ['chama_id' => $chamaId]
        );
    }

    public function pendingRequestByMember(int $chamaId, int $memberId): ?array
    {
        return $this->fetch(
            "SELECT *
             FROM loans
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND source_type = 'member_request'
             AND status = 'pending'
             ORDER BY applied_at DESC, id DESC
             LIMIT 1",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );
    }

    public function approveRequest(int $id, array $data): bool
    {
        return $this->execute(
            'UPDATE loans
             SET principal_amount = :principal_amount,
                 interest_rate = :interest_rate,
                 total_payable = :total_payable,
                 amount_approved = :amount_approved,
                 transaction_cost = :transaction_cost,
                 payment_method = :payment_method,
                 reference_no = :reference_no,
                 disbursement_idempotency_key = :disbursement_idempotency_key,
                 status = :status,
                 due_date = :due_date,
                 approved_at = :approved_at,
                 approved_by = :approved_by,
                 decision_note = :decision_note
             WHERE id = :id',
            [
                'id' => $id,
                'principal_amount' => $data['principal_amount'],
                'interest_rate' => $data['interest_rate'],
                'total_payable' => $data['total_payable'],
                'amount_approved' => $data['amount_approved'],
                'transaction_cost' => $data['transaction_cost'],
                'payment_method' => $data['payment_method'] ?? null,
                'reference_no' => $data['reference_no'] ?? null,
                'disbursement_idempotency_key' => $data['disbursement_idempotency_key'] ?? null,
                'status' => $data['status'],
                'due_date' => $data['due_date'] ?? null,
                'approved_at' => $data['approved_at'],
                'approved_by' => $data['approved_by'],
                'decision_note' => $data['decision_note'] ?? null,
            ]
        );
    }

    public function rejectRequest(int $id, array $data): bool
    {
        return $this->execute(
            'UPDATE loans
             SET principal_amount = :principal_amount,
                 interest_rate = :interest_rate,
                 total_payable = :total_payable,
                 amount_approved = :amount_approved,
                 transaction_cost = :transaction_cost,
                 payment_method = NULL,
                 reference_no = NULL,
                 disbursement_idempotency_key = NULL,
                 status = :status,
                 due_date = :due_date,
                 approved_at = :approved_at,
                 approved_by = :approved_by,
                 decision_note = :decision_note
             WHERE id = :id',
            [
                'id' => $id,
                'principal_amount' => $data['principal_amount'] ?? 0,
                'interest_rate' => $data['interest_rate'] ?? 0,
                'total_payable' => $data['total_payable'] ?? 0,
                'amount_approved' => $data['amount_approved'] ?? null,
                'transaction_cost' => $data['transaction_cost'] ?? 0,
                'status' => $data['status'],
                'due_date' => $data['due_date'] ?? null,
                'approved_at' => $data['approved_at'],
                'approved_by' => $data['approved_by'],
                'decision_note' => $data['decision_note'] ?? null,
            ]
        );
    }

    public function resetToPendingRequest(int $id): bool
    {
        return $this->execute(
            'UPDATE loans
             SET principal_amount = 0,
                 interest_rate = 0,
                 total_payable = 0,
                 amount_approved = NULL,
                 transaction_cost = 0,
                 payment_method = NULL,
                 reference_no = NULL,
                 disbursement_idempotency_key = NULL,
                 status = :status,
                 due_date = NULL,
                 approved_at = NULL,
                 approved_by = NULL,
                 decision_note = NULL
             WHERE id = :id',
            [
                'id' => $id,
                'status' => 'pending',
            ]
        );
    }

    public function hasLedgerActivity(int $id): bool
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS aggregate
             FROM transactions
             WHERE source_type = 'loan_disbursement'
             AND source_id = :loan_id",
            ['loan_id' => $id]
        );

        return (int) ($row['aggregate'] ?? 0) > 0;
    }

    public function openLoansByMember(int $chamaId, int $memberId): array
    {
        return $this->fetchAll(
            "SELECT l.*,
                    GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) AS outstanding_balance
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.member_id = :member_id
             AND l.status IN ('approved', 'disbursed')
             AND GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) > 0
             ORDER BY l.applied_at ASC, l.id ASC",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );
    }

    public function openLoansByMemberForUpdate(int $chamaId, int $memberId): array
    {
        return $this->fetchAll(
            "SELECT l.*,
                    GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) AS outstanding_balance
             FROM loans l
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.member_id = :member_id
             AND l.status IN ('approved', 'disbursed')
             AND GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) > 0
             ORDER BY l.applied_at ASC, l.id ASC
             FOR UPDATE",
            [
                'chama_id' => $chamaId,
                'member_id' => $memberId,
            ]
        );
    }

    public function interestOutstandingByChama(int $chamaId): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(
                GREATEST(
                    (l.total_payable - COALESCE(r.total_repaid, 0))
                    - GREATEST(l.principal_amount - COALESCE(r.total_repaid, 0), 0),
                    0
                )
            ), 0) AS aggregate
            FROM loans l
            LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
            ) r ON r.loan_id = l.id
            WHERE l.chama_id = :chama_id
            AND l.status IN ('approved', 'disbursed', 'closed')",
            ['chama_id' => $chamaId]
        );

        return (float) ($row['aggregate'] ?? 0);
    }

    public function realizedInterestSinceDate(int $chamaId, string $cutoverDate): float
    {
        $row = $this->fetch(
            "SELECT COALESCE(SUM(
                GREATEST(
                    COALESCE(repaid_after_cutover.aggregate, 0)
                    - GREATEST(
                        l.principal_amount - COALESCE(repaid_before_cutover.aggregate, 0),
                        0
                    ),
                    0
                )
            ), 0) AS aggregate
            FROM loans l
            LEFT JOIN (
                SELECT loan_id, SUM(amount) AS aggregate
                FROM repayments
                WHERE is_reversed = 0
                AND payment_date < :cutover_before
                GROUP BY loan_id
            ) repaid_before_cutover ON repaid_before_cutover.loan_id = l.id
            LEFT JOIN (
                SELECT loan_id, SUM(amount) AS aggregate
                FROM repayments
                WHERE is_reversed = 0
                AND payment_date >= :cutover_on_or_after
                GROUP BY loan_id
            ) repaid_after_cutover ON repaid_after_cutover.loan_id = l.id
            WHERE l.chama_id = :chama_id
            AND l.status IN ('approved', 'disbursed', 'closed')",
            [
                'chama_id' => $chamaId,
                'cutover_before' => $cutoverDate,
                'cutover_on_or_after' => $cutoverDate,
            ]
        );

        return (float) ($row['aggregate'] ?? 0);
    }
}
