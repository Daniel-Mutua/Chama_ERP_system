<?php

declare(strict_types=1);

namespace App\Core;

final class Middleware
{
    public static function handle(string $name, Request $request): void
    {
        if ($name === 'auth' && !Auth::check()) {
            Session::flash('error', 'Please log in to continue.');

            if ($request->expectsJson()) {
                Response::json(['message' => 'Unauthenticated'], 401);
            }

            Response::redirect('/login');
        }

        if ($name === 'guest' && Auth::check()) {
            Response::redirect(self::authenticatedRedirect());
        }

        if (str_starts_with($name, 'role:')) {
            $roles = array_map('trim', explode(',', substr($name, 5)));

            if (!Auth::check() || !Auth::hasRole(...$roles)) {
                if ($request->expectsJson()) {
                    Response::json(['message' => 'Forbidden'], 403);
                }

                Session::flash('error', 'You do not have permission to perform that action.');
                Response::redirect(self::authenticatedRedirect());
            }
        }

        if ($name === 'owner' && (!Auth::check() || !Auth::isSystemOwner())) {
            if ($request->expectsJson()) {
                Response::json(['message' => 'Forbidden'], 403);
            }

            Session::flash('error', 'Only the system owner can access that area.');
            Response::redirect(self::authenticatedRedirect());
        }

        if ($name === 'owner-console' && !is_owner_console_request()) {
            if ($request->expectsJson()) {
                Response::json(['message' => 'The backup console is only available from the owner desktop console.'], 403);
            }

            Session::flash('error', 'Backups are only available from the owner desktop console.');
            Response::redirect(self::authenticatedRedirect());
        }
    }

    private static function authenticatedRedirect(): string
    {
        return Auth::hasRole('member') ? '/member-portal' : '/dashboard';
    }
}
