<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class PasswordResetToken extends BaseModel
{
    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO password_reset_tokens (user_id, member_id, issued_by, token_selector, token_hash, purpose, expires_at)
             VALUES (:user_id, :member_id, :issued_by, :token_selector, :token_hash, :purpose, :expires_at)',
            [
                'user_id' => $data['user_id'],
                'member_id' => $data['member_id'] ?? null,
                'issued_by' => $data['issued_by'],
                'token_selector' => $data['token_selector'],
                'token_hash' => $data['token_hash'],
                'purpose' => $data['purpose'] ?? 'password_reset',
                'expires_at' => $data['expires_at'],
            ]
        );
    }

    public function revokeActiveByUser(int $userId, string $purpose = 'password_reset'): bool
    {
        return $this->execute(
            'UPDATE password_reset_tokens
             SET used_at = NOW()
             WHERE user_id = :user_id
             AND purpose = :purpose
             AND used_at IS NULL
             AND expires_at >= NOW()',
            [
                'user_id' => $userId,
                'purpose' => $purpose,
            ]
        );
    }

    public function findActiveBySelector(int $userId, string $selector, string $purpose = 'password_reset'): ?array
    {
        return $this->fetch(
            'SELECT * FROM password_reset_tokens
             WHERE user_id = :user_id
             AND token_selector = :token_selector
             AND purpose = :purpose
             AND used_at IS NULL
             AND expires_at >= NOW()
             LIMIT 1',
            [
                'user_id' => $userId,
                'token_selector' => $selector,
                'purpose' => $purpose,
            ]
        );
    }

    public function markUsed(int $id): bool
    {
        return $this->execute(
            'UPDATE password_reset_tokens SET used_at = NOW() WHERE id = :id AND used_at IS NULL',
            ['id' => $id]
        );
    }
}
