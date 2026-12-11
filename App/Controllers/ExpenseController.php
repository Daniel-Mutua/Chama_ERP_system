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
use App\Models\Expense;
use App\Services\AccountSecurityService;
use App\Services\ExpenseService;
use RuntimeException;

final class ExpenseController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before recording expenses.');
            $this->redirect('/chama');
        }

        $status = trim((string) $request->input('status', ''));
        $expenseModel = new Expense();

        $this->view('expenses/index', [
            'pageTitle' => 'Expenses',
            'chama' => $chama,
            'expenses' => $expenseModel->listByChama((int) $chama['id'], $status !== '' ? $status : null),
            'summary' => $expenseModel->totalsByChama((int) $chama['id']),
            'selectedStatus' => $status,
        ]);
    }

    public function store(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before recording expenses.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'expense_date',
            'category',
            'amount',
            'transaction_cost',
            'description',
            'payment_method',
            'reference_no',
            'idempotency_key',
        ]);
        $adminPassword = (string) $request->input('admin_password', '');
        $errors = Validator::validate($payload + ['admin_password' => $adminPassword], [
            'expense_date' => 'required|date',
            'category' => 'required|min:2',
            'amount' => 'required|numeric',
            'transaction_cost' => 'numeric',
            'description' => 'required|min:3',
            'payment_method' => 'required|in:cash,mpesa,bank,cheque',
            'admin_password' => 'required',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);
            $this->redirect('/expenses');
        }

        try {
            (new AccountSecurityService())->verifyCurrentPassword(
                (int) Auth::id(),
                $adminPassword,
                'The admin password you entered is incorrect.'
            );

            $result = (new ExpenseService())->record((int) $chama['id'], (int) Auth::id(), $payload);
            Session::flash(
                'success',
                $result['status'] === 'pending'
                    ? 'Expense submitted for multi-approval before it posts to the ledger.'
                    : 'Expense posted successfully.'
            );
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/expenses');
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }
    }
}
