<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Session;
use App\Models\Member;
use App\Services\CashbookService;
use App\Services\MonthlyDueService;

final class CashbookController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before viewing the cash book.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $service = new CashbookService();
        $payload = $service->data((int) $chama['id'], $request->only([
            'date_from',
            'date_to',
            'member_id',
            'source_type',
            'payment_method',
        ]));

        $this->view('cashbook/index', [
            'pageTitle' => 'Cash Book',
            'chama' => $chama,
            'members' => (new Member())->listByChama((int) $chama['id']),
            'filters' => $payload['filters'],
            'rows' => $payload['rows'],
            'summary' => $payload['summary'],
            'sourceTypeOptions' => $payload['source_type_options'],
            'paymentMethodOptions' => $payload['payment_method_options'],
        ]);
    }
}
