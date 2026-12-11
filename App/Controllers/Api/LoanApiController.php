<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Loan;
use App\Services\AccountSecurityService;
use App\Services\LoanService;
use App\Services\RepaymentService;
use RuntimeException;

final class LoanApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []]);
        }

        $memberId = $request->input('member_id');
        $status = trim((string) $request->input('status', ''));

        $this->json([
            'data' => (new Loan())->listByChama(
                (int) $chama['id'],
                $memberId !== null && $memberId !== '' ? (int) $memberId : null,
                $status !== '' ? $status : null
            ),
        ]);
    }

    public function store(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.'], 422);
        }

        try {
            (new AccountSecurityService())->verifyCurrentPassword(
                (int) Auth::id(),
                (string) $request->input('admin_password', ''),
                'The admin password you entered is incorrect.'
            );

            $id = (new LoanService())->record((int) $chama['id'], (int) Auth::id(), [
                'member_id' => (int) $request->input('member_id'),
                'principal_amount' => (float) $request->input('principal_amount'),
                'transaction_cost' => (float) $request->input('transaction_cost', 0),
                'interest_rate' => (float) $request->input('interest_rate', 0),
                'applied_date' => (string) $request->input('applied_date'),
                'due_date' => $request->input('due_date'),
                'payment_method' => (string) $request->input('payment_method', 'mpesa'),
                'reference_no' => (string) $request->input('reference_no', ''),
                'notes' => (string) $request->input('notes', ''),
                'idempotency_key' => $request->idempotencyKey(),
            ]);

            $this->json([
                'message' => 'Loan recorded successfully.',
                'id' => $id,
            ], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function repay(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.'], 422);
        }

        try {
            $id = (new RepaymentService())->record((int) $chama['id'], (int) Auth::id(), [
                'loan_id' => (int) $request->input('loan_id'),
                'amount' => (float) $request->input('amount'),
                'transaction_cost' => (float) $request->input('transaction_cost', 0),
                'payment_date' => (string) $request->input('payment_date'),
                'payment_method' => (string) $request->input('payment_method', 'mpesa'),
                'reference_no' => (string) $request->input('reference_no', ''),
                'notes' => (string) $request->input('notes', ''),
                'idempotency_key' => $request->idempotencyKey(),
            ]);

            $this->json([
                'message' => 'Repayment recorded successfully.',
                'id' => $id,
            ], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }
}
