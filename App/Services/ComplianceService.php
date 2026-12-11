<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ComplianceSetting;

final class ComplianceService
{
    private ComplianceSetting $settings;

    public function __construct()
    {
        $this->settings = new ComplianceSetting();
    }

    public function dashboard(int $chamaId): array
    {
        $settings = $this->settings->findByChama($chamaId);
        $stats = $this->settings->consentStats($chamaId, (string) $settings['privacy_version']);

        return [
            'settings' => $settings,
            'consent_stats' => $stats,
            'checklist' => $this->checklist($settings, $stats),
        ];
    }

    public function save(int $chamaId, int $updatedByUserId, array $data): void
    {
        $this->settings->upsert([
            'chama_id' => $chamaId,
            'privacy_notice' => $data['privacy_notice'] ?? '',
            'privacy_version' => $data['privacy_version'] ?? 'v1',
            'odpc_registration_status' => $data['odpc_registration_status'] ?? 'not_started',
            'odpc_registration_number' => $data['odpc_registration_number'] ?? '',
            'data_retention_months' => $data['data_retention_months'] ?? 84,
            'breach_contact_name' => $data['breach_contact_name'] ?? '',
            'breach_contact_email' => $data['breach_contact_email'] ?? '',
            'breach_contact_phone' => $data['breach_contact_phone'] ?? '',
            'member_consent_required' => !empty($data['member_consent_required']),
            'updated_by' => $updatedByUserId,
        ]);

        (new ActivityLogService())->log([
            'chama_id' => $chamaId,
            'user_id' => $updatedByUserId,
            'category' => 'compliance',
            'action' => 'compliance_settings_updated',
            'subject_type' => 'chama_compliance_settings',
            'subject_id' => $chamaId,
            'message' => 'Compliance and privacy settings updated.',
        ]);
    }

    public function consentRequiredForMember(int $chamaId, array $member): bool
    {
        $settings = $this->settings->findByChama($chamaId);

        if (empty($settings['member_consent_required'])) {
            return false;
        }

        return empty($member['privacy_consent_at'])
            || (string) ($member['privacy_consent_version'] ?? '') !== (string) $settings['privacy_version'];
    }

    public function recordConsent(int $chamaId, int $memberId, int $userId): void
    {
        $settings = $this->settings->findByChama($chamaId);
        $this->settings->recordMemberConsent($memberId, (string) $settings['privacy_version']);

        (new ActivityLogService())->log([
            'chama_id' => $chamaId,
            'user_id' => $userId,
            'member_id' => $memberId,
            'category' => 'compliance',
            'action' => 'privacy_notice_accepted',
            'subject_type' => 'member',
            'subject_id' => $memberId,
            'message' => 'Member accepted the current privacy notice.',
            'context' => [
                'privacy_version' => (string) $settings['privacy_version'],
            ],
        ]);
    }

    private function checklist(array $settings, array $stats): array
    {
        $consentComplete = (int) $stats['total_members'] === 0
            || (int) $stats['current_consents'] >= (int) $stats['total_members']
            || empty($settings['member_consent_required']);

        return [
            [
                'label' => 'Privacy notice configured',
                'complete' => trim((string) ($settings['privacy_notice'] ?? '')) !== '',
                'detail' => 'Members should be told what data is processed and why.',
            ],
            [
                'label' => 'ODPC status captured',
                'complete' => in_array((string) ($settings['odpc_registration_status'] ?? ''), ['registered', 'exempt', 'in_progress'], true),
                'detail' => 'Track whether the chama or operator is registered, exempt, or still in progress.',
            ],
            [
                'label' => 'Breach contact set',
                'complete' => trim((string) ($settings['breach_contact_email'] ?? '')) !== '' || trim((string) ($settings['breach_contact_phone'] ?? '')) !== '',
                'detail' => 'Someone should own breach intake and escalation.',
            ],
            [
                'label' => 'Member consent current',
                'complete' => $consentComplete,
                'detail' => $stats['current_consents'] . ' of ' . $stats['total_members'] . ' active members have accepted the current notice.',
            ],
            [
                'label' => 'Retention period set',
                'complete' => (int) ($settings['data_retention_months'] ?? 0) > 0,
                'detail' => 'Retention defaults to seven years unless changed.',
            ],
        ];
    }
}
