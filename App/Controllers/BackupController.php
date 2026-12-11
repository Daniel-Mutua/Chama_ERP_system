<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\BackupRunService;
use App\Services\BackupScheduleService;
use App\Services\BackupStatusService;
use Throwable;

final class BackupController extends Controller
{
    public function index(Request $request): void
    {
        $this->redirect('/settings#system-backups');
    }

    public function saveSchedule(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        try {
            $schedule = (new BackupScheduleService())->save((string) $request->input('frequency', ''));
            $message = !empty($schedule['enabled'])
                ? 'Automatic backups are now set to ' . strtolower((string) $schedule['label']) . '.'
                : 'Automatic backups have been turned off.';

            Session::flash('success', $message);
        } catch (Throwable $throwable) {
            Session::flash('error', 'Unable to update the automatic backup schedule: ' . $throwable->getMessage());
            Session::flashInput($request->all());
        }

        $this->redirect($this->returnPath($request));
    }

    public function runNow(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        try {
            (new BackupRunService())->startManual();
            Session::flash('success', 'Manual backup started. Progress will update on this page.');
        } catch (Throwable $throwable) {
            Session::flash('error', 'Unable to start manual backup: ' . $throwable->getMessage());
        }

        $this->redirect($this->returnPath($request));
    }

    public function status(Request $request): never
    {
        $this->json((new BackupStatusService())->dashboard());
    }

    private function returnPath(Request $request): string
    {
        return '/settings#system-backups';
    }
}
