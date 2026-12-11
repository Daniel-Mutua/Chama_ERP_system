<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\Chama;
use App\Services\DashboardService;
use App\Services\MonthlyDueService;

final class DashboardController extends Controller
{
    public function home(\App\Core\Request $request): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::hasRole('member') ? '/member-portal' : '/dashboard');
        }

        $this->view('dashboard/welcome', ['pageTitle' => 'Chama Management'], 'layouts/guest');
    }

    public function index(\App\Core\Request $request): void
    {
        if (Auth::hasRole('member')) {
            $this->redirect('/member-portal');
        }

        $chama = Auth::activeChama();
        $chamas = Auth::id() !== null ? (new Chama())->allForUser((int) Auth::id()) : [];

        if ($chama !== null) {
            (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        }

        $summary = $chama !== null ? (new DashboardService())->summary((int) $chama['id']) : null;

        $this->view('dashboard/index', [
            'pageTitle' => 'Dashboard',
            'chama' => $chama,
            'chamas' => $chamas,
            'summary' => $summary,
        ]);
    }
}
