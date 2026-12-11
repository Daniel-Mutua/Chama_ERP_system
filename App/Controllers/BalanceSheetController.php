<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Services\MonthlyDueService;
use App\Services\ReportService;

final class BalanceSheetController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before viewing the balance sheet.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $this->view('balance-sheet/index', [
            'pageTitle' => 'Balance Sheet',
            'chama' => $chama,
            'balanceSheet' => (new ReportService())->balanceSheet((int) $chama['id']),
        ]);
    }
}
