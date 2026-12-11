<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\PasswordHasher;
use App\Models\User;
use RuntimeException;

final class AuthService
{
    public function register(array $data): array
    {
        $userModel = new User();

        if ($userModel->findByEmail($data['email']) !== null) {
            throw new RuntimeException('That email address is already registered.');
        }

        $userId = Database::transaction(function () use ($data, $userModel): int {
            return $userModel->create([
                'first_name' => trim($data['first_name']),
                'last_name' => trim($data['last_name']),
                'email' => strtolower(trim($data['email'])),
                'phone' => trim((string) ($data['phone'] ?? '')),
                'password_hash' => PasswordHasher::hash((string) $data['password']),
                'status' => 'active',
            ]);
        });

        return $userModel->findById($userId) ?? throw new RuntimeException('Unable to create the user account.');
    }

    public function authenticate(string $identifier, string $password): array
    {
        $userModel = new User();
        $identifier = trim($identifier);
        $user = $userModel->findByIdentifier($identifier);

        if ($user === null) {
            (new MemberAccessService())->ensureAccountForIdentifier($identifier);
            $user = $userModel->findByIdentifier($identifier);
        }

        if ($user === null || !PasswordHasher::verify($password, (string) $user['password_hash'])) {
            throw new RuntimeException('Invalid email, phone number, or password.');
        }

        if (($user['status'] ?? 'inactive') !== 'active') {
            throw new RuntimeException('Your account is not active.');
        }

        if (PasswordHasher::needsRehash((string) $user['password_hash'])) {
            $userModel->updatePassword((int) $user['id'], PasswordHasher::hash($password));
        }

        $userModel->updateLastLogin((int) $user['id']);

        return $userModel->findById((int) $user['id']) ?? $user;
    }

    public function resetPassword(string $identifier, string $token, string $password): void
    {
        (new PasswordResetService())->resetForIdentifier($identifier, $token, $password);
    }
}
