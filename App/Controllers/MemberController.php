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
use App\Models\User;
use App\Services\MemberAccessService;
use App\Services\MonthlyDueService;
use App\Services\PasswordResetService;

final class MemberController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before adding members.');
            $this->redirect('/chama');
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        $accessProvisioning = (new MemberAccessService())->ensureAccountsForChama((int) $chama['id']);

        $this->view('members/index', [
            'pageTitle' => 'Members',
            'chama' => $chama,
            'members' => (new Member())->listByChama((int) $chama['id']),
            'accessProvisioning' => $accessProvisioning,
            'temporaryPasswordHint' => (new MemberAccessService())->temporaryPasswordHint(),
        ]);
    }

    public function store(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before adding members.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'full_name',
            'email',
            'phone',
            'national_id',
            'access_role',
            'group_role',
            'status',
            'registration_fee_required',
            'registration_fee_amount',
        ]);

        $errors = Validator::validate($payload, [
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'access_role' => 'required|in:admin,treasurer,member',
            'group_role' => 'required|in:chairperson,treasurer,secretary,member',
            'status' => 'required|in:invited,active,inactive',
            'registration_fee_required' => 'in:0,1',
            'registration_fee_amount' => 'numeric',
        ]);

        $registrationFeeRequired = $this->registrationFeeRequiredFlag($payload);
        $registrationFeeAmount = $this->registrationFeeAmount($payload);

        if ($registrationFeeRequired && $registrationFeeAmount <= 0) {
            $errors['registration_fee_amount'][] = 'Registration fee amount must be greater than zero when required.';
        }

        if ((new Member())->findByEmailInChama((int) $chama['id'], strtolower(trim((string) $payload['email']))) !== null) {
            $errors['email'][] = 'A member with that email already exists in this chama.';
        }

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/members');
        }

        $linkedUser = (new User())->findByEmail(strtolower(trim((string) $payload['email'])));
        $inviteStatus = $payload['status'];

        $memberId = (new Member())->create([
            'chama_id' => (int) $chama['id'],
            'user_id' => $linkedUser['id'] ?? null,
            'full_name' => trim((string) $payload['full_name']),
            'email' => strtolower(trim((string) $payload['email'])),
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'national_id' => trim((string) ($payload['national_id'] ?? '')),
            'access_role' => (string) $payload['access_role'],
            'group_role' => (string) $payload['group_role'],
            'status' => (string) $inviteStatus,
            'joined_at' => $inviteStatus === 'active' ? date('Y-m-d') : null,
            'registration_fee_required' => $registrationFeeRequired,
            'registration_fee_amount' => $registrationFeeAmount,
            'invited_by' => (int) Auth::id(),
            'invitation_token' => $linkedUser === null ? bin2hex(random_bytes(16)) : null,
            'invitation_expires_at' => $linkedUser === null ? date('Y-m-d H:i:s', strtotime('+7 days')) : null,
        ]);

        (new MemberAccessService())->ensureLinkedUserForMember($memberId);
        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        Session::flash('success', 'Member saved successfully.');

        $this->redirect('/members');
    }

    public function update(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();
        $memberId = (int) $request->route('id');
        $memberModel = new Member();
        $member = $memberModel->find($memberId);

        if ($chama === null || $member === null || (int) $member['chama_id'] !== (int) $chama['id']) {
            Response::abort(404, 'Member not found.');
        }

        $payload = $request->only([
            'full_name',
            'email',
            'phone',
            'national_id',
            'access_role',
            'group_role',
            'status',
            'registration_fee_required',
            'registration_fee_amount',
        ]);

        $errors = Validator::validate($payload, [
            'full_name' => 'required|min:3',
            'email' => 'required|email',
            'access_role' => 'required|in:admin,treasurer,member',
            'group_role' => 'required|in:chairperson,treasurer,secretary,member',
            'status' => 'required|in:invited,active,inactive',
            'registration_fee_required' => 'in:0,1',
            'registration_fee_amount' => 'numeric',
        ]);

        $registrationFeeRequired = $this->registrationFeeRequiredFlag($payload);
        $registrationFeeAmount = $this->registrationFeeAmount($payload);

        if ($registrationFeeRequired && $registrationFeeAmount <= 0) {
            $errors['registration_fee_amount'][] = 'Registration fee amount must be greater than zero when required.';
        }

        $existing = $memberModel->findByEmailInChama((int) $chama['id'], strtolower(trim((string) $payload['email'])));

        if ($existing !== null && (int) $existing['id'] !== $memberId) {
            $errors['email'][] = 'Another member is already using that email.';
        }

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);

            $this->redirect('/members');
        }

        $memberModel->update($memberId, [
            'full_name' => trim((string) $payload['full_name']),
            'email' => strtolower(trim((string) $payload['email'])),
            'phone' => trim((string) ($payload['phone'] ?? '')),
            'national_id' => trim((string) ($payload['national_id'] ?? '')),
            'access_role' => (string) $payload['access_role'],
            'group_role' => (string) $payload['group_role'],
            'status' => (string) $payload['status'],
            'joined_at' => $this->resolveJoinedAt((string) $payload['status'], $member),
            'registration_fee_required' => $registrationFeeRequired,
            'registration_fee_amount' => $registrationFeeAmount,
        ]);

        (new MemberAccessService())->ensureLinkedUserForMember($memberId);
        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        Session::flash('success', 'Member updated successfully.');

        $this->redirect('/members');
    }

    public function issueResetToken(Request $request): never
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }

        $chama = Auth::activeChama();
        $memberId = (int) $request->route('id');
        $member = (new Member())->find($memberId);

        if ($chama === null || $member === null || (int) $member['chama_id'] !== (int) $chama['id']) {
            Response::abort(404, 'Member not found.');
        }

        try {
            $issued = (new PasswordResetService())->issueForMember((int) $chama['id'], $memberId, (int) Auth::id());
            Session::flash('success', 'One-time reset token for ' . $issued['member_name'] . ': ' . $issued['token'] . ' (expires ' . $issued['expires_at'] . ')');
        } catch (\RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
        }

        $this->redirect('/members');
    }

    private function resolveJoinedAt(string $status, array $member): ?string
    {
        $existingJoinedAt = trim((string) ($member['joined_at'] ?? ''));

        if ($existingJoinedAt !== '') {
            return $existingJoinedAt;
        }

        return $status === 'active' ? date('Y-m-d') : null;
    }

    private function registrationFeeRequiredFlag(array $payload): bool
    {
        return (string) ($payload['registration_fee_required'] ?? '0') === '1';
    }

    private function registrationFeeAmount(array $payload): float
    {
        if (!$this->registrationFeeRequiredFlag($payload)) {
            return 0.0;
        }

        return round((float) ($payload['registration_fee_amount'] ?? 0), 2);
    }
}
