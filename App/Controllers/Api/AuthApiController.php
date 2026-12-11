<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\AuthService;
use RuntimeException;

final class AuthApiController extends Controller
{
    public function register(Request $request): never
    {
        $payload = $request->only(['first_name', 'last_name', 'email', 'phone', 'password']);

        try {
            $user = (new AuthService())->register($payload + ['password_confirmation' => $payload['password'] ?? '']);
            Auth::login($user);

            $this->json([
                'message' => 'Registration successful.',
                'user' => $this->serializeUser($user),
                'active_chama' => Auth::activeChama(),
            ], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function login(Request $request): never
    {
        try {
            $identifier = (string) ($request->input('login') ?? $request->input('email') ?? '');
            $user = (new AuthService())->authenticate($identifier, (string) $request->input('password'));
            Auth::login($user);

            $this->json([
                'message' => 'Login successful.',
                'user' => $this->serializeUser($user),
                'active_chama' => Auth::activeChama(),
            ]);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function logout(Request $request): never
    {
        Auth::logout();
        $this->json(['message' => 'Logged out successfully.']);
    }

    private function serializeUser(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'first_name' => $user['first_name'],
            'last_name' => $user['last_name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'status' => $user['status'],
        ];
    }
}
