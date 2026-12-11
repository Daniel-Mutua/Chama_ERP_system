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
use App\Services\AccountSecurityService;
use App\Services\BackupScheduleService;
use App\Services\BackupStatusService;
use RuntimeException;

final class SettingsController extends Controller
{
    public function index(Request $request): void
    {
        $backupData = [];

        if (Auth::isSystemOwner() && is_owner_console_request()) {
            $scheduleService = new BackupScheduleService();
            $backupData = [
                'backupEmbedded' => true,
                'backupActionBasePath' => 'settings/backups',
                'dashboard' => (new BackupStatusService())->dashboard(),
                'schedule' => $scheduleService->current(),
                'scheduleOptions' => $scheduleService->options(),
            ];
        }

        $this->view('settings/index', [
            'pageTitle' => 'Settings',
            'user' => Auth::user(),
            'member' => Auth::member(),
            'chama' => Auth::activeChama(),
            'canManageBackups' => Auth::isSystemOwner() && is_owner_console_request(),
            'liveSyncInterval' => !empty($backupData) ? 2000 : 4000,
        ] + $backupData);
    }

    public function updatePassword(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $payload = $request->only(['current_password', 'password', 'password_confirmation']);
        $errors = Validator::validate($payload, [
            'current_password' => 'required',
            'password' => 'required|min:8',
            'password_confirmation' => 'required|same:password',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            $this->redirect('/settings');
        }

        try {
            (new AccountSecurityService())->changePassword(
                (int) Auth::id(),
                (string) $payload['current_password'],
                (string) $payload['password']
            );

            Session::flash('success', 'Your password has been updated.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/settings');
    }
}
