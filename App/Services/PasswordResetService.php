<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\PasswordHasher;
use App\Models\Member;
use App\Models\PasswordResetToken;
use App\Models\User;
use RuntimeException;

final class PasswordResetService
{
    private PasswordResetToken $tokens;
    private User $users;
    private ActivityLogService $activityLogs;

    public function __construct()
    {
        $this->tokens = new PasswordResetToken();
        $this->users = new User();
        $this->activityLogs = new ActivityLogService();
    }

    public function issueForMember(int $chamaId, int $memberId, int $issuedByUserId): array
    {
        $member = (new Member())->find($memberId);

        if ($member === null || (int) $member['chama_id'] !== $chamaId) {
            throw new RuntimeException('The selected member was not found in the active chama.');
        }

        $result = (new MemberAccessService())->ensureLinkedUserForMember($memberId);
        $userId = (int) ($result['user_id'] ?? 0);

        if (($result['status'] ?? 'pending') !== 'ready' || $userId <= 0) {
            throw new RuntimeException('A portal account could not be prepared for this member.');
        }

        return Database::transaction(function () use ($chamaId, $member, $memberId, $userId, $issuedByUserId): array {
            $this->tokens->revokeActiveByUser($userId);

            $selector = strtoupper(bin2hex(random_bytes(6)));
            $secret = strtoupper(bin2hex(random_bytes(12)));
            $plaintextToken = $selector . '.' . $secret;
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));

            $this->tokens->create([
                'user_id' => $userId,
                'member_id' => $memberId,
                'issued_by' => $issuedByUserId,
                'token_selector' => $selector,
                'token_hash' => hash('sha256', $secret),
                'purpose' => 'password_reset',
                'expires_at' => $expiresAt,
            ]);

            $this->activityLogs->log([
                'chama_id' => $chamaId,
                'user_id' => $issuedByUserId,
                'member_id' => $memberId,
                'category' => 'security',
                'action' => 'password_reset_issued',
                'severity' => 'warning',
                'subject_type' => 'user',
                'subject_id' => $userId,
                'message' => 'Admin issued a one-time password reset token.',
                'context' => [
                    'expires_at' => $expiresAt,
                    'selector' => $selector,
                ],
            ]);

            return [
                'token' => $plaintextToken,
                'expires_at' => $expiresAt,
                'user_id' => $userId,
                'member_id' => $memberId,
                'member_name' => $member['full_name'],
            ];
        });
    }

    public function resetForIdentifier(string $identifier, string $token, string $password): void
    {
        $identifier = trim($identifier);
        $token = trim($token);
        $user = $this->users->findByIdentifier($identifier);

        if ($user === null) {
            (new MemberAccessService())->ensureAccountForIdentifier($identifier);
            $user = $this->users->findByIdentifier($identifier);
        }

        if ($user === null || ($user['status'] ?? 'inactive') !== 'active') {
            throw new RuntimeException('We could not verify that account with the recovery details provided.');
        }

        [$selector, $secret] = $this->splitToken($token);

        Database::transaction(function () use ($user, $selector, $secret, $password): void {
            $resetToken = $this->tokens->findActiveBySelector((int) $user['id'], $selector);

            if ($resetToken === null || !hash_equals((string) $resetToken['token_hash'], hash('sha256', $secret))) {
                throw new RuntimeException('The reset token is invalid, expired, or has already been used.');
            }

            $this->users->updatePassword((int) $user['id'], PasswordHasher::hash($password));
            $this->tokens->markUsed((int) $resetToken['id']);

            $this->activityLogs->log([
                'user_id' => (int) $user['id'],
                'member_id' => $resetToken['member_id'] !== null ? (int) $resetToken['member_id'] : null,
                'category' => 'security',
                'action' => 'password_reset_completed',
                'severity' => 'warning',
                'subject_type' => 'user',
                'subject_id' => (int) $user['id'],
                'message' => 'Password reset completed with an issued reset token.',
                'context' => [
                    'selector' => $selector,
                ],
            ]);
        });
    }

    private function splitToken(string $token): array
    {
        $parts = explode('.', $token, 2);

        if (count($parts) !== 2 || trim($parts[0]) === '' || trim($parts[1]) === '') {
            throw new RuntimeException('Enter the full reset token exactly as issued by the admin.');
        }

        return [strtoupper(trim($parts[0])), strtoupper(trim($parts[1]))];
    }
}
