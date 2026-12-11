<?php

declare(strict_types=1);

namespace App\Models;

use App\Core\BaseModel;

final class User extends BaseModel
{
    public function findById(int $id): ?array
    {
        return $this->fetch('SELECT * FROM users WHERE id = :id LIMIT 1', ['id' => $id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->fetch('SELECT * FROM users WHERE email = :email LIMIT 1', ['email' => $email]);
    }

    public function findByPhone(string $phone): ?array
    {
        $variants = $this->phoneVariants($phone);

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
            'SELECT * FROM users WHERE phone IN (' . implode(', ', $placeholders) . ') ORDER BY id ASC LIMIT 1'
        );
        $statement->execute($params);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public function findByIdentifier(string $identifier): ?array
    {
        $identifier = trim($identifier);

        if ($identifier === '') {
            return null;
        }

        $emailMatch = filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false
            ? $this->findByEmail(strtolower($identifier))
            : null;

        if ($emailMatch !== null) {
            return $emailMatch;
        }

        $phoneMatch = $this->findByPhone($identifier);

        if ($phoneMatch !== null) {
            return $phoneMatch;
        }

        return $this->findByEmail(strtolower($identifier));
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO users (first_name, last_name, email, phone, password_hash, status, email_verified_at)
             VALUES (:first_name, :last_name, :email, :phone, :password_hash, :status, NOW())',
            [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
                'password_hash' => $data['password_hash'],
                'status' => $data['status'] ?? 'active',
            ]
        );
    }

    public function updateLastLogin(int $id): bool
    {
        return $this->execute(
            'UPDATE users SET last_login_at = NOW() WHERE id = :id',
            ['id' => $id]
        );
    }

    public function updatePassword(int $id, string $passwordHash): bool
    {
        return $this->execute(
            'UPDATE users SET password_hash = :password_hash WHERE id = :id',
            [
                'id' => $id,
                'password_hash' => $passwordHash,
            ]
        );
    }

    public function updateProfile(int $id, array $data): bool
    {
        return $this->execute(
            'UPDATE users
             SET first_name = :first_name,
                 last_name = :last_name,
                 email = :email,
                 phone = :phone
             WHERE id = :id',
            [
                'id' => $id,
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?: null,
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
