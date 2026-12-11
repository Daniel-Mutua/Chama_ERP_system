<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\PasswordHasher;
use App\Models\User;
use RuntimeException;

final class AccountSecurityService
{
    public function verifyCurrentPassword(int $userId, string $password, string $message = 'The password you entered is incorrect.'): void
    {
        if ($password === '') {
            throw new RuntimeException($message);
        }

        $userModel = new User();
        $user = $userModel->findById($userId);
        $passwordHash = (string) ($user['password_hash'] ?? '');

        if ($user === null || $passwordHash === '' || !PasswordHasher::verify($password, $passwordHash)) {
            throw new RuntimeException($message);
        }

        if (PasswordHasher::needsRehash($passwordHash)) {
            $userModel->updatePassword($userId, PasswordHasher::hash($password));
        }
    }

    public function changePassword(int $userId, string $currentPassword, string $newPassword): void
    {
        $userModel = new User();

        $this->verifyCurrentPassword($userId, $currentPassword, 'Your current password is incorrect.');

        if (!$userModel->updatePassword($userId, PasswordHasher::hash($newPassword))) {
            throw new RuntimeException('Unable to update your password. Please try again.');
        }
    }
}
