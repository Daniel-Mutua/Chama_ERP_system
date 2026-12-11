<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Models\ApprovalPolicy;
use App\Services\ApprovalService;
use App\Services\ExpenseService;
use App\Services\LoanService;
use App\Services\MerryGoRoundService;
use RuntimeException;

final class ApprovalController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing approvals.');
            $this->redirect('/chama');
        }

        $status = trim((string) $request->input('status', 'pending'));
        $service = new ApprovalService();

        $this->view('approvals/index', [
            'pageTitle' => 'Approvals',
            'chama' => $chama,
            'policies' => $service->policies((int) $chama['id']),
            'actionLabels' => ApprovalPolicy::ACTION_LABELS,
            'requests' => $service->listByChama((int) $chama['id'], $status !== '' ? $status : null),
            'selectedStatus' => $status,
        ]);
    }

    public function savePolicy(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing approvals.');
            $this->redirect('/chama');
        }

        try {
            (new ApprovalService())->savePolicy(
                (int) $chama['id'],
                (string) $request->route('action'),
                [
                    'is_enabled' => $request->input('is_enabled') === '1',
                    'required_approvals' => $request->input('required_approvals', 1),
                    'threshold_amount' => $request->input('threshold_amount', 0),
                ],
                (int) Auth::id()
            );
            Session::flash('success', 'Approval policy updated.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/approvals');
    }

    public function approve(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing approvals.');
            $this->redirect('/chama');
        }

        try {
            $approval = (new ApprovalService())->approve((int) $request->route('id'), (int) Auth::id(), (string) $request->input('comment', ''));

            if ($approval['ready']) {
                $this->executeApprovedRequest((int) $chama['id'], $approval['request'], (int) Auth::id());
                Session::flash('success', 'Approval threshold met and the request has been executed.');
            } else {
                Session::flash('success', 'Approval recorded. Waiting for more approvals.');
            }
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/approvals');
    }

    public function reject(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing approvals.');
            $this->redirect('/chama');
        }

        $reason = trim((string) $request->input('reason', ''));

        try {
            $approvalRequest = (new ApprovalService())->reject((int) $request->route('id'), (int) Auth::id(), $reason);

            if (($approvalRequest['action_type'] ?? '') === 'expense_posting' && ($approvalRequest['subject_id'] ?? null) !== null) {
                (new ExpenseService())->rejectPending((int) $chama['id'], (int) $approvalRequest['subject_id'], (int) Auth::id(), $reason);
            }

            Session::flash('success', 'Approval request rejected.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/approvals');
    }

    private function executeApprovedRequest(int $chamaId, array $approvalRequest, int $executedByUserId): void
    {
        $payload = is_array($approvalRequest['payload'] ?? null) ? $approvalRequest['payload'] : [];
        $approvalRequestId = (int) $approvalRequest['id'];

        match ((string) $approvalRequest['action_type']) {
            'loan_approval' => (new LoanService())->approveRequest($chamaId, (int) $payload['loan_id'], $executedByUserId, $payload['approval_payload']),
            'expense_posting' => (new ExpenseService())->postPending($chamaId, (int) $payload['expense_id'], $executedByUserId),
            'merry_go_round_payout' => (new MerryGoRoundService())->payApproved($chamaId, (int) $payload['slot_id'], $executedByUserId, $payload['payout']),
            default => throw new RuntimeException('Unsupported approval request type.'),
        };

        (new ApprovalService())->markExecuted($approvalRequestId, $executedByUserId);
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }
    }
}
