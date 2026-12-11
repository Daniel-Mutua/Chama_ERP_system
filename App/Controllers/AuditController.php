<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\ActivityLogService;
use App\Services\LedgerIntegrityService;

final class AuditController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before running integrity checks.');
            $this->redirect('/chama');
        }

        $report = (new LedgerIntegrityService())->verify((int) $chama['id']);

        $this->view('audit/index', [
            'pageTitle' => 'Integrity',
            'chama' => $chama,
            'report' => $report,
            'activityLogs' => (new ActivityLogService())->recent((int) $chama['id'], 20),
        ]);
    }
}
