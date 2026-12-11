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
use App\Models\Contribution;
use App\Models\Member;
use App\Services\AccountSecurityService;
use App\Services\ContributionService;
use App\Services\DashboardService;
use App\Services\MonthlyDueService;
use RuntimeException;

final class ContributionController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before recording contributions.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $selectedMemberId = $request->input('member_id');
        $memberId = $selectedMemberId !== null && $selectedMemberId !== '' ? (int) $selectedMemberId : null;

        $this->view('contributions/index', [
            'pageTitle' => 'Contributions',
            'chama' => $chama,
            'members' => (new Member())->listByChama((int) $chama['id']),
            'contributions' => (new Contribution())->listByChama((int) $chama['id'], $memberId),
            'summary' => (new DashboardService())->summary((int) $chama['id']),
            'selectedMemberId' => $memberId,
        ]);
    }

    public function store(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before recording contributions.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'member_id',
            'amount',
            'transaction_cost',
            'contribution_date',
            'schedule_type',
            'period_start',
            'period_end',
            'payment_method',
            'reference_no',
            'notes',
            'idempotency_key',
        ]);
        $adminPassword = (string) $request->input('admin_password', '');

        $errors = Validator::validate($payload + ['admin_password' => $adminPassword], [
            'member_id' => 'required|numeric',
            'amount' => 'required|numeric',
            'transaction_cost' => 'numeric',
            'contribution_date' => 'required|date',
            'schedule_type' => 'required|in:weekly,monthly,adhoc',
            'payment_method' => 'required|in:cash,mpesa,bank,cheque',
            'admin_password' => 'required',
        ]);

        if ((float) ($payload['amount'] ?? 0) <= 0) {
            $errors['amount'][] = 'Contribution amount must be greater than zero.';
        }

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/contributions');
        }

        try {
            (new AccountSecurityService())->verifyCurrentPassword(
                (int) Auth::id(),
                $adminPassword,
                'The admin password you entered is incorrect.'
            );

            (new ContributionService())->record((int) $chama['id'], (int) Auth::id(), $payload);
            Session::flash('success', 'Contribution recorded successfully.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/contributions');
    }
}
