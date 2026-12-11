<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\DarajaCallbackLog;
use App\Models\DarajaTransaction;
use App\Services\AccountSecurityService;
use App\Services\DarajaService;
use RuntimeException;

final class DarajaApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        $this->json([
            'config' => (new DarajaService())->configSummary(),
            'data' => (new DarajaService())->listTransactions($chama['id'] ?? null, 30),
        ]);
    }

    public function logs(Request $request): never
    {
        $chama = Auth::activeChama();
        $chamaId = $chama['id'] ?? null;
        $filters = [
            'status' => trim((string) ($request->input('status') ?? '')),
            'operation' => trim((string) ($request->input('operation') ?? '')),
            'event_type' => trim((string) ($request->input('event_type') ?? '')),
            'processed' => (string) ($request->input('processed') ?? ''),
            'search' => trim((string) ($request->input('search') ?? '')),
        ];
        $transactionModel = new DarajaTransaction();
        $callbackModel = new DarajaCallbackLog();

        $this->json([
            'filters' => $filters,
            'status_counts' => $transactionModel->statusCounts($chamaId !== null ? (int) $chamaId : null),
            'transactions' => $transactionModel->searchLogs($chamaId !== null ? (int) $chamaId : null, $filters, 60),
            'callbacks' => $callbackModel->listForLogs($chamaId !== null ? (int) $chamaId : null, $filters, 80),
        ]);
    }

    public function contributionStkPush(Request $request): never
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

            $transaction = (new DarajaService())->initiateContributionStkPush((int) $chama['id'], (int) Auth::id(), $request->only([
                'member_id',
                'amount',
                'contribution_date',
                'schedule_type',
                'period_start',
                'period_end',
                'phone_number',
                'reference_no',
                'notes',
            ]) + [
                'idempotency_key' => $request->idempotencyKey(),
            ]);

            $this->json(['message' => 'STK push submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function registerC2BUrls(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->registerC2BUrls($chama['id'] ?? null, (int) Auth::id());
            $this->json(['message' => 'C2B URL registration submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function simulateC2B(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->simulateC2B($chama['id'] ?? null, (int) Auth::id(), $request->only([
                'member_id',
                'amount',
                'phone_number',
                'bill_ref_number',
            ]));
            $this->json(['message' => 'C2B simulation submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function queryAccountBalance(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->queryAccountBalance($chama['id'] ?? null, (int) Auth::id());
            $this->json(['message' => 'Account balance query submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function initiateB2C(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->initiateB2C($chama['id'] ?? null, (int) Auth::id(), $request->only([
                'amount',
                'phone_number',
                'account_reference',
                'remarks',
                'occasion',
                'command_id',
            ]));
            $this->json(['message' => 'B2C request submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function queryStkStatus(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->queryStkStatus((int) $request->route('id'), $chama['id'] ?? null);
            $this->json(['message' => 'STK status query submitted.', 'data' => $transaction]);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function queryTransactionStatus(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->queryTransactionStatus((int) $request->route('id'), $chama['id'] ?? null, (int) Auth::id());
            $this->json(['message' => 'Transaction status query submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    public function reverseTransaction(Request $request): never
    {
        $chama = Auth::activeChama();

        try {
            $transaction = (new DarajaService())->requestReversal((int) $request->route('id'), $chama['id'] ?? null, (int) Auth::id());
            $this->json(['message' => 'Reversal request submitted.', 'data' => $transaction], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }
}
