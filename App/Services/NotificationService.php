<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\Loan;
use App\Models\Notification;

final class NotificationService
{
    private Notification $notifications;

    public function __construct()
    {
        $this->notifications = new Notification();
    }

    public function forAdmin(int $chamaId, ?int $userId = null): array
    {
        $this->generateOperationalReminders($chamaId);

        return $this->notifications->listForAdmin($chamaId, $userId);
    }

    public function forMember(int $chamaId, int $memberId, ?int $userId = null): array
    {
        $this->generateMemberReminders($chamaId, $memberId);

        return $this->notifications->listForMember($chamaId, $memberId, $userId);
    }

    public function unreadCountForAdmin(int $chamaId, ?int $userId = null): int
    {
        $this->generateOperationalReminders($chamaId);

        return $this->notifications->unreadCountForAdmin($chamaId, $userId);
    }

    public function unreadCountForMember(int $chamaId, int $memberId, ?int $userId = null): int
    {
        $this->generateMemberReminders($chamaId, $memberId);

        return $this->notifications->unreadCountForMember($chamaId, $memberId, $userId);
    }

    public function notifyMember(
        int $chamaId,
        int $memberId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $dedupeKey = null,
        array $payload = []
    ): int {
        return $this->notifications->upsert([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
            'recipient_role' => 'member',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'dedupe_key' => $dedupeKey,
            'payload' => $payload,
            'status' => 'pending',
        ]);
    }

    public function notifyAdmins(
        int $chamaId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null,
        ?string $dedupeKey = null,
        array $payload = []
    ): int {
        return $this->notifications->upsert([
            'chama_id' => $chamaId,
            'member_id' => null,
            'recipient_role' => 'official',
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'action_url' => $actionUrl,
            'dedupe_key' => $dedupeKey,
            'payload' => $payload,
            'status' => 'pending',
        ]);
    }

    public function markRead(int $notificationId, int $chamaId): bool
    {
        return $this->notifications->markRead($notificationId, $chamaId);
    }

    public function markAllReadForAdmin(int $chamaId): bool
    {
        return $this->notifications->markAllReadForChama($chamaId);
    }

    public function markAllReadForMember(int $chamaId, int $memberId, ?int $userId = null): bool
    {
        return $this->notifications->markAllReadForMember($chamaId, $memberId, $userId);
    }

    public function dismissForAdmin(int $notificationId, int $chamaId, int $userId): bool
    {
        return $this->notifications->dismissForAdmin($notificationId, $chamaId, $userId);
    }

    public function dismissForMember(int $notificationId, int $chamaId, int $memberId, int $userId): bool
    {
        return $this->notifications->dismissForMember($notificationId, $chamaId, $memberId, $userId);
    }

    public function generateOperationalReminders(int $chamaId): void
    {
        $pendingRequests = (new Loan())->countPendingByChama($chamaId);

        if ($pendingRequests > 0) {
            $this->notifyAdmins(
                $chamaId,
                'approval_required',
                'Loan requests waiting',
                $pendingRequests . ' member loan request' . ($pendingRequests === 1 ? ' is' : 's are') . ' waiting for review.',
                url('loans'),
                'loan-requests-' . $chamaId . '-' . date('Y-m-d'),
                ['pending_requests' => $pendingRequests]
            );
        }

        $unmatched = $this->unmatchedMpesaCount($chamaId);

        if ($unmatched > 0) {
            $this->notifyAdmins(
                $chamaId,
                'mpesa_unmatched',
                'M-Pesa payments need matching',
                $unmatched . ' successful M-Pesa payment' . ($unmatched === 1 ? ' is' : 's are') . ' not linked to a member contribution.',
                url('daraja'),
                'mpesa-unmatched-' . $chamaId . '-' . date('Y-m-d'),
                ['unmatched_payments' => $unmatched]
            );
        }

        foreach ($this->overdueLoanRows($chamaId) as $loan) {
            $this->notifyAdmins(
                $chamaId,
                'loan_due',
                'Loan overdue: ' . $loan['full_name'],
                'Outstanding balance ' . format_money((float) $loan['outstanding_balance']) . ' was due on ' . format_date((string) $loan['due_date']) . '.',
                url('loans'),
                'admin-overdue-loan-' . $loan['id'],
                ['loan_id' => (int) $loan['id']]
            );
        }
    }

    public function generateMemberReminders(int $chamaId, int $memberId): void
    {
        (new MonthlyDueService())->ensureDuesThrough($chamaId, date('Y-m-d'));
        $dueRows = $this->openDueRows($chamaId, $memberId);

        foreach ($dueRows as $due) {
            $outstanding = max(0, (float) $due['due_amount'] - (float) $due['covered_amount']);

            if ($outstanding <= 0.009) {
                continue;
            }

            $this->notifyMember(
                $chamaId,
                $memberId,
                'contribution_reminder',
                'Contribution due for ' . date('F Y', strtotime((string) $due['due_month'])),
                'You have ' . format_money($outstanding) . ' outstanding for this contribution period.',
                url('member-portal/pay'),
                'member-due-' . $due['id'],
                ['due_id' => (int) $due['id'], 'outstanding_amount' => $outstanding]
            );
        }

        foreach ($this->memberLoanDueRows($chamaId, $memberId) as $loan) {
            $this->notifyMember(
                $chamaId,
                $memberId,
                'loan_due',
                'Loan payment due',
                'Your outstanding loan balance is ' . format_money((float) $loan['outstanding_balance']) . ' and the due date is ' . format_date((string) $loan['due_date']) . '.',
                url('member-portal/loan'),
                'member-loan-due-' . $loan['id'],
                ['loan_id' => (int) $loan['id']]
            );
        }
    }

    private function openDueRows(int $chamaId, int $memberId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT *
             FROM member_monthly_dues
             WHERE chama_id = :chama_id
             AND member_id = :member_id
             AND status IN ('pending', 'partial')
             ORDER BY due_month ASC
             LIMIT 6"
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
        ]);

        return $statement->fetchAll();
    }

    private function memberLoanDueRows(int $chamaId, int $memberId): array
    {
        $statement = Database::connection()->prepare(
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
             AND l.due_date IS NOT NULL
             AND l.due_date <= :window_end
             AND GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) > 0
             ORDER BY l.due_date ASC
             LIMIT 5"
        );
        $statement->execute([
            'chama_id' => $chamaId,
            'member_id' => $memberId,
            'window_end' => date('Y-m-d', strtotime('+7 days')),
        ]);

        return $statement->fetchAll();
    }

    private function overdueLoanRows(int $chamaId): array
    {
        $statement = Database::connection()->prepare(
            "SELECT l.*, m.full_name,
                    GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) AS outstanding_balance
             FROM loans l
             INNER JOIN members m ON m.id = l.member_id
             LEFT JOIN (
                SELECT loan_id, SUM(amount) AS total_repaid
                FROM repayments
                WHERE is_reversed = 0
                GROUP BY loan_id
             ) r ON r.loan_id = l.id
             WHERE l.chama_id = :chama_id
             AND l.status IN ('approved', 'disbursed')
             AND l.due_date IS NOT NULL
             AND l.due_date < CURDATE()
             AND GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0) > 0
             ORDER BY l.due_date ASC
             LIMIT 10"
        );
        $statement->execute(['chama_id' => $chamaId]);

        return $statement->fetchAll();
    }

    private function unmatchedMpesaCount(int $chamaId): int
    {
        $statement = Database::connection()->prepare(
            "SELECT COUNT(*) AS aggregate
             FROM daraja_transactions
             WHERE chama_id = :chama_id
             AND category = 'contribution'
             AND status = 'success'
             AND reconciliation_status = 'unmatched'"
        );
        $statement->execute(['chama_id' => $chamaId]);
        $row = $statement->fetch();

        return (int) ($row['aggregate'] ?? 0);
    }
}
