<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\Chama;
use App\Models\LoanInterestRateHistory;
use App\Models\Member;
use App\Services\AccountingService;

final class ChamaController extends Controller
{
    public function index(Request $request): void
    {
        if (Auth::hasRole('member')) {
            Session::flash('error', 'Chama settings are managed from the admin portal only.');
            $this->redirect('/member-portal');
        }

        $chama = Auth::activeChama();

        $this->view('chamas/index', [
            'pageTitle' => 'Chama Settings',
            'chama' => $chama,
            'chamas' => (new Chama())->allForUser((int) Auth::id()),
            'accounting' => $chama !== null ? (new AccountingService())->openingState((int) $chama['id']) : null,
            'rateHistory' => $chama !== null ? (new LoanInterestRateHistory())->listByChama((int) $chama['id']) : [],
        ]);
    }

    public function store(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        if (Auth::hasRole('member')) {
            Session::flash('error', 'Chama settings are managed from the admin portal only.');
            $this->redirect('/member-portal');
        }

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

        $errors = Validator::validate($payload, [
            'name' => 'required|min:3',
            'contribution_schedule' => 'required|in:weekly,monthly',
            'default_contribution_amount' => 'required|numeric',
            'loan_interest_rate' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/chama');
        }

        $user = Auth::user();

        $chamaId = Database::transaction(function () use ($payload, $user): int {
            $chamaId = (new Chama())->create([
                'name' => trim((string) $payload['name']),
                'description' => trim((string) ($payload['description'] ?? '')),
                'registration_number' => trim((string) ($payload['registration_number'] ?? '')),
                'contribution_schedule' => (string) $payload['contribution_schedule'],
                'default_contribution_amount' => (float) $payload['default_contribution_amount'],
                'loan_interest_rate' => (float) $payload['loan_interest_rate'],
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
                'rate_percent' => (float) $payload['loan_interest_rate'],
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
        Session::flash('success', 'Chama created successfully.');

        $this->redirect('/dashboard');
    }

    public function update(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chamaId = (int) $request->route('id');

        if ((new Member())->findByUserAndChama((int) Auth::id(), $chamaId) === null) {
            Response::abort(403, 'You do not belong to that chama.');
        }

        $payload = $request->only([
            'name',
            'description',
            'registration_number',
            'contribution_schedule',
            'default_contribution_amount',
            'loan_interest_rate',
            'loan_interest_rate_effective_date',
            'loan_interest_rate_note',
            'merry_go_round_enabled',
            'start_date',
        ]);

        $errors = Validator::validate($payload, [
            'name' => 'required|min:3',
            'contribution_schedule' => 'required|in:weekly,monthly',
            'default_contribution_amount' => 'required|numeric',
            'loan_interest_rate' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/chama');
        }

        $existingChama = (new Chama())->find($chamaId);

        (new Chama())->update($chamaId, [
            'name' => trim((string) $payload['name']),
            'description' => trim((string) ($payload['description'] ?? '')),
            'registration_number' => trim((string) ($payload['registration_number'] ?? '')),
            'contribution_schedule' => (string) $payload['contribution_schedule'],
            'default_contribution_amount' => (float) $payload['default_contribution_amount'],
            'loan_interest_rate' => (float) $payload['loan_interest_rate'],
            'merry_go_round_enabled' => ($payload['merry_go_round_enabled'] ?? '0') === '1' ? 1 : 0,
            'start_date' => $payload['start_date'] ?: null,
        ]);

        if ($existingChama !== null && (float) $existingChama['loan_interest_rate'] !== (float) $payload['loan_interest_rate']) {
            (new LoanInterestRateHistory())->create([
                'chama_id' => $chamaId,
                'rate_percent' => (float) $payload['loan_interest_rate'],
                'effective_date' => $payload['loan_interest_rate_effective_date'] ?: date('Y-m-d'),
                'notes' => trim((string) ($payload['loan_interest_rate_note'] ?? '')) ?: 'Loan rate updated from settings',
                'created_by' => (int) Auth::id(),
            ]);
        }

        Auth::setActiveChama($chamaId);
        Session::flash('success', 'Chama details updated successfully.');

        $this->redirect('/chama');
    }

    public function saveAccountingSettings(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chamaId = (int) $request->route('id');

        if ((new Member())->findByUserAndChama((int) Auth::id(), $chamaId) === null) {
            Response::abort(403, 'You do not belong to that chama.');
        }

        $payload = $request->only([
            'opening_balance_date',
            'opening_balance',
            'opening_notes',
        ]);

        $errors = Validator::validate($payload, [
            'opening_balance_date' => 'required|date',
            'opening_balance' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/chama');
        }

        (new AccountingService())->saveOpeningBalance(
            $chamaId,
            (int) Auth::id(),
            (string) $payload['opening_balance_date'],
            (float) $payload['opening_balance'],
            trim((string) ($payload['opening_notes'] ?? ''))
        );

        Auth::setActiveChama($chamaId);
        Session::flash('success', 'Accounting opening balance updated successfully.');

        $this->redirect('/chama');
    }
}
