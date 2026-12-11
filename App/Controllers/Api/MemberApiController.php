<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Member;
use App\Models\User;
use App\Services\MemberAccessService;
use App\Services\MonthlyDueService;
use App\Services\PasswordResetService;
use App\Services\ReportService;

final class MemberApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []]);
        }

        $this->json(['data' => (new Member())->listByChama((int) $chama['id'])]);
    }

    public function statementReport(Request $request): never
    {
        $chama = Auth::activeChama();
        $memberId = (int) $request->route('id');
        $member = (new Member())->find($memberId);

        if ($chama === null || $member === null || (int) $member['chama_id'] !== (int) $chama['id']) {
            $this->json(['message' => 'Member not found.'], 404);
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        $payload = (new ReportService())->memberStatementExportPayload((int) $chama['id'], [
            ...$member,
            'chama_name' => (string) ($chama['name'] ?? 'Chama'),
        ], $request->only([
            'date_from',
            'date_to',
            'all_time',
        ]));

        $this->json([
            'data' => $payload,
        ]);
    }

    public function portalStatementReport(Request $request): never
    {
        $chama = Auth::activeChama();
        $member = Auth::member();

        if ($chama === null || $member === null) {
            $this->json(['message' => 'Your member statement is not available right now.'], 422);
        }

        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));
        $payload = (new ReportService())->memberStatementExportPayload((int) $chama['id'], [
            ...$member,
            'chama_name' => (string) ($chama['name'] ?? 'Chama'),
        ], $request->only([
            'date_from',
            'date_to',
            'all_time',
        ]));

        $this->json([
            'data' => $payload,
        ]);
    }

    public function store(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.'], 422);
        }

        $linkedUser = (new User())->findByEmail(strtolower(trim((string) $request->input('email'))));
        $status = (string) $request->input('status', 'active');
        $registrationFeeRequired = $this->registrationFeeRequiredFlag($request->input('registration_fee_required', '0'));
        $registrationFeeAmount = $registrationFeeRequired
            ? round((float) $request->input('registration_fee_amount', 0), 2)
            : 0.0;

        if ($registrationFeeRequired && $registrationFeeAmount <= 0) {
            $this->json(['message' => 'Registration fee amount must be greater than zero when required.'], 422);
        }

        $memberId = (new Member())->create([
            'chama_id' => (int) $chama['id'],
            'user_id' => $linkedUser['id'] ?? null,
            'full_name' => trim((string) $request->input('full_name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => trim((string) $request->input('phone', '')),
            'national_id' => trim((string) $request->input('national_id', '')),
            'access_role' => (string) $request->input('access_role', 'member'),
            'group_role' => (string) $request->input('group_role', 'member'),
            'status' => $status,
            'joined_at' => $status === 'active' ? date('Y-m-d') : null,
            'registration_fee_required' => $registrationFeeRequired,
            'registration_fee_amount' => $registrationFeeAmount,
            'invited_by' => (int) Auth::id(),
            'invitation_token' => $linkedUser === null ? bin2hex(random_bytes(16)) : null,
            'invitation_expires_at' => $linkedUser === null ? date('Y-m-d H:i:s', strtotime('+7 days')) : null,
        ]);

        (new MemberAccessService())->ensureLinkedUserForMember($memberId);
        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $this->json([
            'message' => 'Member saved successfully.',
            'data' => (new Member())->find($memberId),
        ], 201);
    }

    public function update(Request $request): never
    {
        $chama = Auth::activeChama();
        $memberId = (int) $request->route('id');
        $memberModel = new Member();
        $member = $memberModel->find($memberId);

        if ($chama === null || $member === null || (int) $member['chama_id'] !== (int) $chama['id']) {
            $this->json(['message' => 'Member not found.'], 404);
        }

        $status = (string) $request->input('status', 'active');
        $registrationFeeRequired = $this->registrationFeeRequiredFlag($request->input('registration_fee_required', '0'));
        $registrationFeeAmount = $registrationFeeRequired
            ? round((float) $request->input('registration_fee_amount', 0), 2)
            : 0.0;

        if ($registrationFeeRequired && $registrationFeeAmount <= 0) {
            $this->json(['message' => 'Registration fee amount must be greater than zero when required.'], 422);
        }

        $memberModel->update($memberId, [
            'full_name' => trim((string) $request->input('full_name')),
            'email' => strtolower(trim((string) $request->input('email'))),
            'phone' => trim((string) $request->input('phone', '')),
            'national_id' => trim((string) $request->input('national_id', '')),
            'access_role' => (string) $request->input('access_role', 'member'),
            'group_role' => (string) $request->input('group_role', 'member'),
            'status' => $status,
            'joined_at' => $this->resolveJoinedAt($status, $member),
            'registration_fee_required' => $registrationFeeRequired,
            'registration_fee_amount' => $registrationFeeAmount,
        ]);

        (new MemberAccessService())->ensureLinkedUserForMember($memberId);
        (new MonthlyDueService())->ensureDuesThrough((int) $chama['id'], date('Y-m-d'));

        $this->json([
            'message' => 'Member updated successfully.',
            'data' => $memberModel->find($memberId),
        ]);
    }

    public function issueResetToken(Request $request): never
    {
        $chama = Auth::activeChama();
        $memberId = (int) $request->route('id');
        $member = (new Member())->find($memberId);

        if ($chama === null || $member === null || (int) $member['chama_id'] !== (int) $chama['id']) {
            $this->json(['message' => 'Member not found.'], 404);
        }

        try {
            $issued = (new PasswordResetService())->issueForMember((int) $chama['id'], $memberId, (int) Auth::id());
            $this->json([
                'message' => 'Reset token issued successfully.',
                'data' => $issued,
            ], 201);
        } catch (\RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }
    }

    private function resolveJoinedAt(string $status, array $member): ?string
    {
        $existingJoinedAt = trim((string) ($member['joined_at'] ?? ''));

        if ($existingJoinedAt !== '') {
            return $existingJoinedAt;
        }

        return $status === 'active' ? date('Y-m-d') : null;
    }

    private function registrationFeeRequiredFlag(mixed $value): bool
    {
        return trim((string) $value) === '1';
    }
}
