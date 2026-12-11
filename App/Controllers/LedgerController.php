<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Member;
use App\Models\Transaction;
use App\Services\MonthlyDueService;

final class LedgerController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before viewing the ledger.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $selectedMemberId = $request->input('member_id');
        $selectedSourceType = trim((string) $request->input('source_type', ''));
        $memberId = $selectedMemberId !== null && $selectedMemberId !== '' ? (int) $selectedMemberId : null;

        $this->view('ledger/index', [
            'pageTitle' => 'Ledger',
            'chama' => $chama,
            'members' => (new Member())->listByChama((int) $chama['id']),
            'transactions' => (new Transaction())->listByChama((int) $chama['id'], $memberId, $selectedSourceType !== '' ? $selectedSourceType : null),
            'selectedMemberId' => $memberId,
            'selectedSourceType' => $selectedSourceType,
        ]);
    }
}
