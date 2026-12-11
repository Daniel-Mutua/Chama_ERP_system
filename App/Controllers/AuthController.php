<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\AuthService;
use RuntimeException;

final class AuthController extends Controller
{
    public function showLogin(Request $request): void
    {
        $this->view('auth/login', ['pageTitle' => 'Login'], 'layouts/guest');
    }

    public function showRegister(Request $request): void
    {
        $this->view('auth/register', ['pageTitle' => 'Register'], 'layouts/guest');
    }

    public function showForgotPassword(Request $request): void
    {
        $this->view('auth/forgot-password', ['pageTitle' => 'Forgot Password'], 'layouts/guest');
    }

    public function register(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $payload = $request->only(['first_name', 'last_name', 'email', 'phone', 'password', 'password_confirmation']);
        $errors = Validator::validate($payload, [
            'first_name' => 'required|min:2',
            'last_name' => 'required|min:2',
            'email' => 'required|email',
            'password' => 'required|min:8',
            'password_confirmation' => 'required|same:password',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput([
                'first_name' => $payload['first_name'] ?? '',
                'last_name' => $payload['last_name'] ?? '',
                'email' => $payload['email'] ?? '',
                'phone' => $payload['phone'] ?? '',
            ]);

            $this->redirect('/register');
        }

        try {
            $user = (new AuthService())->register($payload);
            Auth::login($user);
            Session::flash('success', 'Account created successfully. You can now create your first chama.');

            $this->redirect('/dashboard');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput([
                'first_name' => $payload['first_name'] ?? '',
                'last_name' => $payload['last_name'] ?? '',
                'email' => $payload['email'] ?? '',
                'phone' => $payload['phone'] ?? '',
            ]);

            $this->redirect('/register');
        }
    }

    public function login(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $payload = $request->only(['login', 'password']);
        $errors = Validator::validate($payload, [
            'login' => 'required|min:3',
            'password' => 'required|min:8',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput(['login' => $payload['login'] ?? '']);

            $this->redirect('/login');
        }

        try {
            $user = (new AuthService())->authenticate((string) $payload['login'], (string) $payload['password']);
            Auth::login($user);
            Session::flash('success', 'Welcome back.');

            $this->redirect(Auth::hasRole('member') ? '/member-portal' : '/dashboard');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput(['login' => $payload['login'] ?? '']);

            $this->redirect('/login');
        }
    }

    public function forgotPassword(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $payload = $request->only(['login', 'reset_token', 'password', 'password_confirmation']);
        $errors = Validator::validate($payload, [
            'login' => 'required|min:3',
            'reset_token' => 'required|min:10',
            'password' => 'required|min:8',
            'password_confirmation' => 'required|same:password',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput([
                'login' => $payload['login'] ?? '',
                'reset_token' => $payload['reset_token'] ?? '',
            ]);

            $this->redirect('/forgot-password');
        }

        try {
            (new AuthService())->resetPassword(
                (string) $payload['login'],
                (string) $payload['reset_token'],
                (string) $payload['password']
            );

            Session::flash('success', 'Your password has been reset. You can now sign in with the new password.');
            $this->redirect('/login');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput([
                'login' => $payload['login'] ?? '',
                'reset_token' => $payload['reset_token'] ?? '',
            ]);

            $this->redirect('/forgot-password');
        }
    }

    public function logout(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        Auth::logout();
        Session::flash('success', 'You have been logged out.');

        $this->redirect('/login');
    }
}
