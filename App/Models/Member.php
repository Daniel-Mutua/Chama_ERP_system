<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class Member extends BaseModel
{
    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM members WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findForUpdate(int $id): ?array
    {
        return $this->fetch(
            'SELECT * FROM members WHERE id = :id LIMIT 1 FOR UPDATE',
            ['id' => $id]
        );
    }

    public function findByUserAndChama(int $userId, int $chamaId): ?array
    {
        return $this->fetch(
            'SELECT * FROM members WHERE user_id = :user_id AND chama_id = :chama_id LIMIT 1',
            ['user_id' => $userId, 'chama_id' => $chamaId]
        );
    }

    public function getFirstActiveForUser(int $userId): ?array
    {
        return $this->fetch(
            "SELECT * FROM members WHERE user_id = :user_id AND status = 'active' ORDER BY created_at ASC LIMIT 1",
            ['user_id' => $userId]
        );
    }

    public function findByEmailInChama(int $chamaId, string $email): ?array
    {
        return $this->fetch(
            'SELECT * FROM members WHERE chama_id = :chama_id AND email = :email LIMIT 1',
            ['chama_id' => $chamaId, 'email' => $email]
        );
    }

    public function findActiveByIdentifier(string $identifier): ?array
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return null;
        }

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false) {
            $member = $this->fetch(
                "SELECT * FROM members
                 WHERE status = 'active'
                 AND LOWER(email) = :email
                 ORDER BY id ASC
                 LIMIT 1",
                ['email' => strtolower($identifier)]
            );

            if ($member !== null) {
                return $member;
            }
        }

        $variants = $this->phoneVariants($identifier);

        if ($variants === []) {
            return null;
        }

        $placeholders = [];
        $params = [];

        foreach ($variants as $index => $variant) {
            $placeholder = ':phone_' . $index;
            $placeholders[] = $placeholder;
            $params['phone_' . $index] = $variant;
        }

        $statement = $this->db->prepare(
            "SELECT *
             FROM members
             WHERE status = 'active'
             AND phone IN (" . implode(', ', $placeholders) . ')
             ORDER BY id ASC
             LIMIT 1'
        );
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function listByChama(int $chamaId): array
    {
        return $this->fetchAll(
            'SELECT m.*, u.email AS linked_user_email
                    ,COALESCE(d.total_due, 0)
                        + CASE
                            WHEN m.registration_fee_required = 1 AND m.joined_at IS NOT NULL
                                THEN m.registration_fee_amount
                            ELSE 0
                          END AS total_due_amount
                    ,COALESCE(d.total_due_outstanding, 0) AS monthly_due_outstanding_amount
                    ,CASE
                        WHEN m.registration_fee_required = 1 AND m.joined_at IS NOT NULL
                            THEN GREATEST(m.registration_fee_amount - COALESCE(f.total_fee_paid, 0), 0)
                        ELSE 0
                     END AS registration_fee_outstanding_amount
                    ,COALESCE(f.total_fee_paid, 0) AS registration_fee_paid_amount
                    ,COALESCE(d.total_due_outstanding, 0)
                        + CASE
                            WHEN m.registration_fee_required = 1 AND m.joined_at IS NOT NULL
                                THEN GREATEST(m.registration_fee_amount - COALESCE(f.total_fee_paid, 0), 0)
                            ELSE 0
                          END AS due_outstanding_amount
                    ,COALESCE(l.total_loan_outstanding, 0) AS loan_outstanding_amount
             FROM members m
              LEFT JOIN users u ON u.id = m.user_id
              LEFT JOIN (
                 SELECT member_id,
                       SUM(due_amount) AS total_due,
                       SUM(due_amount - covered_amount) AS total_due_outstanding
                 FROM member_monthly_dues
                 WHERE chama_id = :dues_chama_id
                 GROUP BY member_id
              ) d ON d.member_id = m.id
              LEFT JOIN (
                 SELECT member_id,
                        SUM(registration_fee_applied_amount) AS total_fee_paid
                 FROM contributions
                 WHERE chama_id = :fees_chama_id
                 AND is_reversed = 0
                 GROUP BY member_id
              ) f ON f.member_id = m.id
              LEFT JOIN (
                 SELECT l.member_id,
                        SUM(GREATEST(l.total_payable - COALESCE(r.total_repaid, 0), 0)) AS total_loan_outstanding
                 FROM loans l
                 LEFT JOIN (
                    SELECT loan_id, SUM(amount) AS total_repaid
                    FROM repayments
                    WHERE is_reversed = 0
                    GROUP BY loan_id
                ) r ON r.loan_id = l.id
                WHERE l.chama_id = :loans_chama_id
                AND l.status IN ("approved", "disbursed", "closed")
                GROUP BY l.member_id
             ) l ON l.member_id = m.id
             WHERE m.chama_id = :chama_id
             ORDER BY FIELD(m.status, "active", "invited", "inactive"), m.full_name ASC',
            [
                'chama_id' => $chamaId,
                'dues_chama_id' => $chamaId,
                'fees_chama_id' => $chamaId,
                'loans_chama_id' => $chamaId,
            ]
        );
    }

    public function countActiveByChama(int $chamaId): int
    {
        $row = $this->fetch(
            "SELECT COUNT(*) AS aggregate FROM members WHERE chama_id = :chama_id AND status = 'active'",
            ['chama_id' => $chamaId]
        );

        return (int) ($row['aggregate'] ?? 0);
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO members (chama_id, user_id, full_name, email, phone, national_id, access_role, group_role, status, joined_at, registration_fee_required, registration_fee_amount, invited_by, invitation_token, invitation_expires_at)
             VALUES (:chama_id, :user_id, :full_name, :email, :phone, :national_id, :access_role, :group_role, :status, :joined_at, :registration_fee_required, :registration_fee_amount, :invited_by, :invitation_token, :invitation_expires_at)',
            [
                'chama_id' => $data['chama_id'],
                'user_id' => $data['user_id'] ?: null,
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
                'national_id' => $data['national_id'] ?: null,
                'access_role' => $data['access_role'],
                'group_role' => $data['group_role'],
                'status' => $data['status'],
                'joined_at' => $data['joined_at'] ?: null,
                'registration_fee_required' => !empty($data['registration_fee_required']) ? 1 : 0,
                'registration_fee_amount' => $data['registration_fee_amount'] ?? 0,
                'invited_by' => $data['invited_by'] ?: null,
                'invitation_token' => $data['invitation_token'] ?: null,
                'invitation_expires_at' => $data['invitation_expires_at'] ?: null,
            ]
        );
    }

    public function update(int $id, array $data): bool
    {
        return $this->execute(
            'UPDATE members
             SET full_name = :full_name,
                 email = :email,
                 phone = :phone,
                 national_id = :national_id,
                 access_role = :access_role,
                 group_role = :group_role,
                 status = :status,
                 joined_at = :joined_at,
                 registration_fee_required = :registration_fee_required,
                 registration_fee_amount = :registration_fee_amount
             WHERE id = :id',
            [
                'id' => $id,
                'full_name' => $data['full_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
                'national_id' => $data['national_id'] ?: null,
                'access_role' => $data['access_role'],
                'group_role' => $data['group_role'],
                'status' => $data['status'],
                'joined_at' => $data['joined_at'] ?: null,
                'registration_fee_required' => !empty($data['registration_fee_required']) ? 1 : 0,
                'registration_fee_amount' => $data['registration_fee_amount'] ?? 0,
            ]
        );
    }

    public function assignUser(int $id, ?int $userId): bool
    {
        return $this->execute(
            'UPDATE members SET user_id = :user_id WHERE id = :id',
            [
                'id' => $id,
                'user_id' => $userId,
            ]
        );
    }

    private function phoneVariants(string $phone): array
    {
        $trimmed = trim($phone);
        $digits = preg_replace('/\D+/', '', $trimmed) ?? '';
        $variants = [];

        if ($trimmed !== '') {
            $variants[] = $trimmed;
        }

        if ($digits !== '') {
            $variants[] = $digits;

            if (str_starts_with($digits, '0') && strlen($digits) === 10) {
                $variants[] = '254' . substr($digits, 1);
            }

            if (str_starts_with($digits, '254') && strlen($digits) === 12) {
                $variants[] = '0' . substr($digits, 3);
            }

            if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) === 9) {
                $variants[] = '254' . $digits;
                $variants[] = '0' . $digits;
            }
        }

        return array_values(array_unique(array_filter($variants, static fn (string $value): bool => $value !== '')));
    }
}
