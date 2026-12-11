<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class ComplianceSetting extends BaseModel
{
    public function findByChama(int $chamaId): array
    {
        $row = $this->fetch(
            'SELECT *
             FROM chama_compliance_settings
             WHERE chama_id = :chama_id
             LIMIT 1',
            ['chama_id' => $chamaId]
        );

        return $row ?? $this->defaults($chamaId);
    }

    public function upsert(array $data): bool
    {
        return $this->execute(
            'INSERT INTO chama_compliance_settings (
                chama_id,
                privacy_notice,
                privacy_version,
                odpc_registration_status,
                odpc_registration_number,
                data_retention_months,
                breach_contact_name,
                breach_contact_email,
                breach_contact_phone,
                member_consent_required,
                updated_by
             ) VALUES (
                :chama_id,
                :privacy_notice,
                :privacy_version,
                :odpc_registration_status,
                :odpc_registration_number,
                :data_retention_months,
                :breach_contact_name,
                :breach_contact_email,
                :breach_contact_phone,
                :member_consent_required,
                :updated_by
             )
             ON DUPLICATE KEY UPDATE
                privacy_notice = VALUES(privacy_notice),
                privacy_version = VALUES(privacy_version),
                odpc_registration_status = VALUES(odpc_registration_status),
                odpc_registration_number = VALUES(odpc_registration_number),
                data_retention_months = VALUES(data_retention_months),
                breach_contact_name = VALUES(breach_contact_name),
                breach_contact_email = VALUES(breach_contact_email),
                breach_contact_phone = VALUES(breach_contact_phone),
                member_consent_required = VALUES(member_consent_required),
                updated_by = VALUES(updated_by)',
            [
                'chama_id' => $data['chama_id'],
                'privacy_notice' => trim((string) ($data['privacy_notice'] ?? '')) ?: $this->defaultPrivacyNotice(),
                'privacy_version' => trim((string) ($data['privacy_version'] ?? 'v1')) ?: 'v1',
                'odpc_registration_status' => $data['odpc_registration_status'] ?? 'not_started',
                'odpc_registration_number' => trim((string) ($data['odpc_registration_number'] ?? '')) ?: null,
                'data_retention_months' => max(1, (int) ($data['data_retention_months'] ?? 84)),
                'breach_contact_name' => trim((string) ($data['breach_contact_name'] ?? '')) ?: null,
                'breach_contact_email' => trim((string) ($data['breach_contact_email'] ?? '')) ?: null,
                'breach_contact_phone' => trim((string) ($data['breach_contact_phone'] ?? '')) ?: null,
                'member_consent_required' => !empty($data['member_consent_required']) ? 1 : 0,
                'updated_by' => $data['updated_by'] ?? null,
            ]
        );
    }

    public function consentStats(int $chamaId, string $version): array
    {
        $row = $this->fetch(
            'SELECT COUNT(*) AS total_members,
                    COALESCE(SUM(CASE WHEN privacy_consent_at IS NOT NULL AND privacy_consent_version = :version THEN 1 ELSE 0 END), 0) AS current_consents
             FROM members
             WHERE chama_id = :chama_id
             AND status = "active"',
            [
                'chama_id' => $chamaId,
                'version' => $version,
            ]
        ) ?: [];

        return [
            'total_members' => (int) ($row['total_members'] ?? 0),
            'current_consents' => (int) ($row['current_consents'] ?? 0),
        ];
    }

    public function recordMemberConsent(int $memberId, string $version): bool
    {
        return $this->execute(
            'UPDATE members
             SET privacy_consent_at = NOW(),
                 privacy_consent_version = :privacy_consent_version
             WHERE id = :id',
            [
                'id' => $memberId,
                'privacy_consent_version' => $version,
            ]
        );
    }

    public function defaultPrivacyNotice(): string
    {
        return 'This chama records member identity, contact, contribution, loan, repayment, M-Pesa, audit, and report data so officials can manage group finances transparently. Access is limited by role, finance changes are audited, and records are retained for operational, legal, and member accountability purposes.';
    }

    private function defaults(int $chamaId): array
    {
        return [
            'chama_id' => $chamaId,
            'privacy_notice' => $this->defaultPrivacyNotice(),
            'privacy_version' => 'v1',
            'odpc_registration_status' => 'not_started',
            'odpc_registration_number' => null,
            'data_retention_months' => 84,
            'breach_contact_name' => null,
            'breach_contact_email' => null,
            'breach_contact_phone' => null,
            'member_consent_required' => 1,
        ];
    }
}
