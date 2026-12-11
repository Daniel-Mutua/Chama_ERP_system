<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\PasswordHasher;
use App\Models\Member;
use App\Models\User;

final class MemberAccessService
{
    public function ensureAccountsForChama(int $chamaId): array
    {
        $members = (new Member())->listByChama($chamaId);
        $summary = [
            'ready_count' => 0,
            'created_count' => 0,
            'linked_count' => 0,
            'synced_count' => 0,
            'pending_count' => 0,
        ];

        foreach ($members as $member) {
            $result = $this->ensureLinkedUserForMember((int) $member['id']);

            if (($result['status'] ?? 'pending') === 'ready') {
                $summary['ready_count']++;
            } else {
                $summary['pending_count']++;
            }

            $action = $result['action'] ?? null;

            if ($action === 'created') {
                $summary['created_count']++;
            } elseif ($action === 'linked') {
                $summary['linked_count']++;
            } elseif ($action === 'synced') {
                $summary['synced_count']++;
            }
        }

        return $summary;
    }

    public function ensureAccountForIdentifier(string $identifier): ?array
    {
        $member = (new Member())->findActiveByIdentifier($identifier);

        if ($member === null) {
            return null;
        }

        return $this->ensureLinkedUserForMember((int) $member['id']);
    }

    public function ensureLinkedUserForMember(int $memberId): array
    {
        $memberModel = new Member();
        $userModel = new User();
        $member = $memberModel->find($memberId);

        if ($member === null) {
            return ['status' => 'pending', 'action' => null];
        }

        if (($member['status'] ?? 'inactive') !== 'active') {
            return ['status' => 'pending', 'action' => null];
        }

        return Database::transaction(function () use ($member, $memberModel, $userModel): array {
            $currentMember = $memberModel->find((int) $member['id']) ?? $member;
            $linkedUser = !empty($currentMember['user_id']) ? $userModel->findById((int) $currentMember['user_id']) : null;

            if ($linkedUser !== null) {
                $this->syncUserProfile($userModel, $linkedUser, $currentMember);

                return ['status' => 'ready', 'action' => 'synced', 'user_id' => (int) $linkedUser['id']];
            }

            $existingUser = $this->findExistingUserForMember($userModel, $currentMember);

            if ($existingUser !== null) {
                $memberModel->assignUser((int) $currentMember['id'], (int) $existingUser['id']);
                $this->syncUserProfile($userModel, $existingUser, $currentMember);

                return ['status' => 'ready', 'action' => 'linked', 'user_id' => (int) $existingUser['id']];
            }

            [$firstName, $lastName] = $this->splitName((string) $currentMember['full_name']);
            $email = $this->resolveUniqueEmail($userModel, $currentMember);
            $normalizedPhone = $this->normalizePhone((string) ($currentMember['phone'] ?? ''), false);
            $userId = $userModel->create([
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $email,
                'phone' => $normalizedPhone,
                'password_hash' => PasswordHasher::hash($this->randomPassword()),
                'status' => 'active',
            ]);

            $memberModel->assignUser((int) $currentMember['id'], $userId);

            return ['status' => 'ready', 'action' => 'created', 'user_id' => $userId];
        });
    }

    public function temporaryPasswordHint(): string
    {
        return 'Admin-issued one-time reset token required.';
    }

    public function resetTemporaryPasswordsForChama(int $chamaId): int
    {
        $memberModel = new Member();
        $userModel = new User();
        $resetCount = 0;

        foreach ($memberModel->listByChama($chamaId) as $member) {
            if (($member['status'] ?? 'inactive') !== 'active' || ($member['access_role'] ?? 'member') !== 'member') {
                continue;
            }

            $result = $this->ensureLinkedUserForMember((int) $member['id']);

            if (($result['status'] ?? 'pending') !== 'ready') {
                continue;
            }

            $userId = (int) ($result['user_id'] ?? 0);

            if ($userId <= 0) {
                continue;
            }

            $userModel->updatePassword($userId, PasswordHasher::hash($this->randomPassword()));
            $resetCount++;
        }

        return $resetCount;
    }

    private function findExistingUserForMember(User $userModel, array $member): ?array
    {
        $email = strtolower(trim((string) ($member['email'] ?? '')));

        if ($email !== '') {
            $user = $userModel->findByEmail($email);

            if ($user !== null) {
                return $user;
            }
        }

        $phone = trim((string) ($member['phone'] ?? ''));

        return $phone !== '' ? $userModel->findByPhone($phone) : null;
    }

    private function syncUserProfile(User $userModel, array $user, array $member): void
    {
        [$firstName, $lastName] = $this->splitName((string) $member['full_name']);
        $email = strtolower(trim((string) ($member['email'] ?? '')));
        $phone = $this->normalizePhone((string) ($member['phone'] ?? ''), false);
        $existingPhone = $this->normalizePhone((string) ($user['phone'] ?? ''), false);
        $resolvedEmail = $user['email'];
        $resolvedPhone = $user['phone'];

        if ($email !== '' && $email !== (string) $user['email']) {
            $emailOwner = $userModel->findByEmail($email);

            if ($emailOwner === null || (int) $emailOwner['id'] === (int) $user['id']) {
                $resolvedEmail = $email;
            }
        }

        if ($phone !== null && $phone !== $existingPhone) {
            $phoneOwner = $userModel->findByPhone($phone);

            if ($phoneOwner === null || (int) $phoneOwner['id'] === (int) $user['id']) {
                $resolvedPhone = $phone;
            }
        }

        $userModel->updateProfile((int) $user['id'], [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $resolvedEmail,
            'phone' => $resolvedPhone,
        ]);
    }

    private function resolveUniqueEmail(User $userModel, array $member): string
    {
        $email = strtolower(trim((string) ($member['email'] ?? '')));

        if ($email !== '' && $userModel->findByEmail($email) === null) {
            return $email;
        }

        return 'member' . (int) $member['id'] . '@members.chama.local';
    }

    private function splitName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $firstName = $parts[0] ?? 'Member';
        $lastName = trim(implode(' ', array_slice($parts, 1)));

        return [$firstName, $lastName !== '' ? $lastName : 'Account'];
    }

    private function normalizePhone(string $phone, bool $throwOnInvalid = true): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '254' . substr($digits, 1);
        }

        if ((str_starts_with($digits, '7') || str_starts_with($digits, '1')) && strlen($digits) === 9) {
            $digits = '254' . $digits;
        }

        if (!preg_match('/^254(7\d{8}|1\d{8})$/', $digits)) {
            if ($throwOnInvalid) {
                throw new \RuntimeException('Invalid phone number format.');
            }

            return null;
        }

        return $digits;
    }

    private function randomPassword(): string
    {
        return bin2hex(random_bytes(16));
    }
}
