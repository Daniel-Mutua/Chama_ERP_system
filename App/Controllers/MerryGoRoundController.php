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
use App\Models\Member;
use App\Models\MerryGoRound;
use App\Services\MerryGoRoundService;
use RuntimeException;

final class MerryGoRoundController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing merry-go-round cycles.');
            $this->redirect('/chama');
        }

        $cycleName = trim((string) $request->input('cycle_name', ''));
        $model = new MerryGoRound();

        $this->view('merry-go-round/index', [
            'pageTitle' => 'Merry-Go-Round',
            'chama' => $chama,
            'members' => (new Member())->listByChama((int) $chama['id']),
            'slots' => $model->listByChama((int) $chama['id'], $cycleName !== '' ? $cycleName : null),
            'cycles' => $model->cycleNames((int) $chama['id']),
            'summary' => $model->summary((int) $chama['id']),
            'selectedCycleName' => $cycleName,
        ]);
    }

    public function store(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing merry-go-round cycles.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'member_id',
            'cycle_name',
            'payout_order',
            'payout_amount',
            'scheduled_payout_date',
            'notes',
        ]);
        $errors = Validator::validate($payload, [
            'member_id' => 'required|numeric',
            'cycle_name' => 'required|min:2',
            'payout_order' => 'required|numeric',
            'payout_amount' => 'required|numeric',
            'scheduled_payout_date' => 'required|date',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);
            $this->redirect('/merry-go-round');
        }

        try {
            (new MerryGoRoundService())->createSlot((int) $chama['id'], (int) Auth::id(), $payload);
            Session::flash('success', 'Merry-go-round payout slot created.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/merry-go-round');
    }

    public function pay(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing merry-go-round cycles.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'actual_payout_date',
            'payment_method',
            'reference_no',
            'transaction_cost',
            'notes',
            'idempotency_key',
        ]);
        $errors = Validator::validate($payload, [
            'actual_payout_date' => 'required|date',
            'payment_method' => 'required|in:cash,mpesa,bank,cheque',
            'transaction_cost' => 'numeric',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);
            $this->redirect('/merry-go-round');
        }

        try {
            $result = (new MerryGoRoundService())->requestPayout((int) $chama['id'], (int) $request->route('id'), (int) Auth::id(), $payload);
            Session::flash(
                'success',
                $result['status'] === 'pending_approval'
                    ? 'Merry-go-round payout submitted for multi-approval.'
                    : 'Merry-go-round payout posted successfully.'
            );
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/merry-go-round');
    }

    public function skip(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing merry-go-round cycles.');
            $this->redirect('/chama');
        }

        try {
            (new MerryGoRoundService())->skip((int) $chama['id'], (int) $request->route('id'), (int) Auth::id(), (string) $request->input('notes', ''));
            Session::flash('success', 'Merry-go-round payout slot skipped.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/merry-go-round');
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }
    }
}
