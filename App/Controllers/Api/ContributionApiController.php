<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Contribution;
use App\Services\AccountSecurityService;
use App\Services\ContributionService;
use RuntimeException;

final class ContributionApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []]);
        }

        $memberId = $request->input('member_id');

        $this->json([
            'data' => (new Contribution())->listByChama(
                (int) $chama['id'],
                $memberId !== null && $memberId !== '' ? (int) $memberId : null
            ),
        ]);
    }

    public function history(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []]);
        }

        $memberId = (int) $request->route('memberId');

        $this->json([
            'data' => (new Contribution())->historyByMember((int) $chama['id'], $memberId),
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

            $id = (new ContributionService())->record((int) $chama['id'], (int) Auth::id(), [
                'member_id' => (int) $request->input('member_id'),
                'amount' => (float) $request->input('amount'),
                'transaction_cost' => (float) $request->input('transaction_cost', 0),
                'contribution_date' => (string) $request->input('contribution_date'),
                'schedule_type' => (string) $request->input('schedule_type', 'monthly'),
                'period_start' => $request->input('period_start'),
                'period_end' => $request->input('period_end'),
                'payment_method' => (string) $request->input('payment_method', 'mpesa'),
                'reference_no' => (string) $request->input('reference_no', ''),
                'notes' => (string) $request->input('notes', ''),
                'idempotency_key' => $request->idempotencyKey(),
            ]);

            $this->json([
                'message' => 'Contribution recorded successfully.',
                'id' => $id,
            ], 201);
        } catch (RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }
}
