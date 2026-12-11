<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\Request;
use App\Models\Chama;
use App\Models\LoanInterestRateHistory;
use App\Models\Member;
use App\Services\AccountingService;

final class ChamaApiController extends Controller
{
    public function index(Request $request): never
    {
        $this->json([
            'data' => (new Chama())->allForUser((int) Auth::id()),
            'active_chama_id' => Auth::activeChamaId(),
        ]);
    }

    public function store(Request $request): never
    {
        $payload = $request->only([
            'name',
            'description',
            'registration_number',
            'contribution_schedule',
            'default_contribution_amount',
            'loan_interest_rate',
            'merry_go_round_enabled',
            'start_date',
        ]);

        $user = Auth::user();

        $chamaId = Database::transaction(function () use ($payload, $user): int {
            $chamaId = (new Chama())->create([
                'name' => trim((string) $payload['name']),
                'description' => trim((string) ($payload['description'] ?? '')),
                'registration_number' => trim((string) ($payload['registration_number'] ?? '')),
                'contribution_schedule' => (string) ($payload['contribution_schedule'] ?? 'monthly'),
                'default_contribution_amount' => (float) ($payload['default_contribution_amount'] ?? 0),
                'loan_interest_rate' => (float) ($payload['loan_interest_rate'] ?? 10),
                'merry_go_round_enabled' => ($payload['merry_go_round_enabled'] ?? '1') === '1' ? 1 : 0,
                'start_date' => $payload['start_date'] ?: null,
                'created_by' => (int) $user['id'],
            ]);

            (new Member())->create([
                'chama_id' => $chamaId,
                'user_id' => (int) $user['id'],
                'full_name' => trim($user['first_name'] . ' ' . $user['last_name']),
                'email' => $user['email'],
                'phone' => $user['phone'] ?? null,
                'national_id' => null,
                'access_role' => 'admin',
                'group_role' => 'chairperson',
                'status' => 'active',
                'joined_at' => date('Y-m-d'),
                'invited_by' => (int) $user['id'],
                'invitation_token' => null,
                'invitation_expires_at' => null,
            ]);

            $effectiveDate = $payload['start_date'] ?: date('Y-m-d');
            (new LoanInterestRateHistory())->create([
                'chama_id' => $chamaId,
                'rate_percent' => (float) ($payload['loan_interest_rate'] ?? 10),
                'effective_date' => $effectiveDate,
                'notes' => 'Initial loan interest rate',
                'created_by' => (int) $user['id'],
            ]);

            (new AccountingService())->saveOpeningBalance(
                $chamaId,
                (int) $user['id'],
                $effectiveDate,
                0.0,
                'Initial opening balance'
            );

            return $chamaId;
        });

        Auth::setActiveChama($chamaId);

        $this->json([
            'message' => 'Chama created successfully.',
            'data' => (new Chama())->find($chamaId),
        ], 201);
    }

    public function update(Request $request): never
    {
        $chamaId = (int) $request->route('id');

        if ((new Member())->findByUserAndChama((int) Auth::id(), $chamaId) === null) {
            $this->json(['message' => 'Forbidden'], 403);
        }

        $existingChama = (new Chama())->find($chamaId);

        (new Chama())->update($chamaId, [
            'name' => trim((string) $request->input('name')),
            'description' => trim((string) $request->input('description', '')),
            'registration_number' => trim((string) $request->input('registration_number', '')),
            'contribution_schedule' => (string) $request->input('contribution_schedule', 'monthly'),
            'default_contribution_amount' => (float) $request->input('default_contribution_amount', 0),
            'loan_interest_rate' => (float) $request->input('loan_interest_rate', 10),
            'merry_go_round_enabled' => $request->input('merry_go_round_enabled', '0') === '1' ? 1 : 0,
            'start_date' => $request->input('start_date') ?: null,
        ]);

        if ($existingChama !== null && (float) $existingChama['loan_interest_rate'] !== (float) $request->input('loan_interest_rate', 10)) {
            (new LoanInterestRateHistory())->create([
                'chama_id' => $chamaId,
                'rate_percent' => (float) $request->input('loan_interest_rate', 10),
                'effective_date' => (string) ($request->input('loan_interest_rate_effective_date') ?: date('Y-m-d')),
                'notes' => trim((string) $request->input('loan_interest_rate_note', '')) ?: 'Loan rate updated from settings',
                'created_by' => (int) Auth::id(),
            ]);
        }

        Auth::setActiveChama($chamaId);

        $this->json([
            'message' => 'Chama updated successfully.',
            'data' => (new Chama())->find($chamaId),
        ]);
    }

    public function saveAccountingSettings(Request $request): never
    {
        $chamaId = (int) $request->route('id');

        if ((new Member())->findByUserAndChama((int) Auth::id(), $chamaId) === null) {
            $this->json(['message' => 'Forbidden'], 403);
        }

        (new AccountingService())->saveOpeningBalance(
            $chamaId,
            (int) Auth::id(),
            (string) $request->input('opening_balance_date'),
            (float) $request->input('opening_balance', 0),
            trim((string) $request->input('opening_notes', ''))
        );

        $this->json([
            'message' => 'Accounting settings updated successfully.',
            'data' => (new AccountingService())->openingState($chamaId),
        ]);
    }
}
