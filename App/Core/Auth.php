<?php

declare(strict_types=1);

namespace App\Core;

use App\Models\Chama;
use App\Models\Member;
use App\Models\User;

final class Auth
{
    private static ?array $user = null;
    private static ?array $member = null;
    private static ?array $chama = null;

    public static function check(): bool
    {
        return Session::has('auth_user_id');
    }

    public static function id(): ?int
    {
        return self::check() ? (int) Session::get('auth_user_id') : null;
    }

    public static function user(): ?array
    {
        if (!self::check()) {
            return null;
        }

        if (self::$user === null) {
            self::$user = (new User())->findById((int) Session::get('auth_user_id'));
        }

        return self::$user;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::put('auth_user_id', (int) $user['id']);
        self::$user = $user;
        self::$member = null;
        self::$chama = null;

        $member = (new Member())->getFirstActiveForUser((int) $user['id']);

        if ($member !== null) {
            Session::put('active_chama_id', (int) $member['chama_id']);
            self::$member = $member;
        }
    }

    public static function logout(): void
    {
        Session::forget('auth_user_id');
        Session::forget('active_chama_id');
        self::$user = null;
        self::$member = null;
        self::$chama = null;
        Session::regenerate();
    }

    public static function activeChamaId(): ?int
    {
        if (!Session::has('active_chama_id')) {
            return null;
        }

        return (int) Session::get('active_chama_id');
    }

    public static function setActiveChama(int $chamaId): void
    {
        $member = (new Member())->findByUserAndChama((int) self::id(), $chamaId);

        if ($member !== null) {
            Session::put('active_chama_id', $chamaId);
            self::$member = $member;
            self::$chama = null;
        }
    }

    public static function member(): ?array
    {
        if (!self::check() || self::activeChamaId() === null) {
            return null;
        }

        if (self::$member === null) {
            self::$member = (new Member())->findByUserAndChama((int) self::id(), (int) self::activeChamaId());
        }

        return self::$member;
    }

    public static function activeChama(): ?array
    {
        if (self::activeChamaId() === null) {
            return null;
        }

        if (self::$chama === null) {
            self::$chama = (new Chama())->find((int) self::activeChamaId());
        }

        return self::$chama;
    }

    public static function hasRole(string ...$roles): bool
    {
        $member = self::member();

        if ($member === null) {
            return false;
        }

        return in_array($member['access_role'], $roles, true);
    }

    public static function isSystemOwner(): bool
    {
        $user = self::user();

        if ($user === null) {
            return false;
        }

        $ownerEmails = self::configuredOwnerValues('SYSTEM_OWNER_EMAILS', 'SYSTEM_OWNER_EMAIL');
        $ownerIds = self::configuredOwnerValues('SYSTEM_OWNER_IDS', 'SYSTEM_OWNER_ID');
        $userEmail = strtolower(trim((string) ($user['email'] ?? '')));
        $userId = (string) (int) ($user['id'] ?? 0);

        return ($userEmail !== '' && in_array($userEmail, $ownerEmails, true))
            || ($userId !== '0' && in_array($userId, $ownerIds, true));
    }

    private static function configuredOwnerValues(string ...$keys): array
    {
        $values = [];

        foreach ($keys as $key) {
            $rawValue = trim((string) env($key, ''));

            if ($rawValue === '') {
                continue;
            }

            foreach (explode(',', $rawValue) as $value) {
                $normalized = strtolower(trim($value));

                if ($normalized !== '') {
                    $values[] = $normalized;
                }
            }
        }

        return array_values(array_unique($values));
    }
}
