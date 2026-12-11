<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\DocumentVerificationService;
use App\Services\ReportService;

final class ReportApiController extends Controller
{
    public function memberSummary(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []], 422);
        }

        $this->json([
            'data' => (new ReportService())->visualSummaryPayload((int) $chama['id']),
        ]);
    }

    public function issueDocumentVerification(Request $request): never
    {
        $chama = Auth::activeChama();
        $userId = Auth::id();
        $member = Auth::member();

        if ($chama === null || $userId === null) {
            $this->json(['message' => 'No active chama selected.'], 422);
        }

        $payload = $request->all();

        if (Auth::hasRole('member')) {
            try {
                $payload = $this->memberStatementVerificationPayload($payload, $member, $chama);
            } catch (\RuntimeException $exception) {
                $this->json(['message' => $exception->getMessage()], 422);
            }
        }

        try {
            $verification = (new DocumentVerificationService())->issue(
                (int) $chama['id'],
                $userId,
                $payload
            );
        } catch (\RuntimeException $exception) {
            $this->json(['message' => $exception->getMessage()], 422);
        }

        $this->json([
            'message' => 'Document verification issued successfully.',
            'data' => $verification,
        ], 201);
    }

    private function memberStatementVerificationPayload(array $payload, ?array $member, ?array $chama): array
    {
        if ($member === null || $chama === null) {
            throw new \RuntimeException('Your member statement is not available right now.');
        }

        if (strtolower(trim((string) ($payload['report_type'] ?? ''))) !== 'member_statement') {
            throw new \RuntimeException('Members can only verify their own statement PDFs.');
        }

        $memberName = (string) ($member['full_name'] ?? 'Member');
        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $filters['member'] = $memberName;
        $filters['scope'] = !empty($payload['all_time']) ? 'All time' : (string) ($filters['scope'] ?? 'Selected period');

        return [
            ...$payload,
            'report_type' => 'member_statement',
            'title' => trim((string) ($payload['title'] ?? '')) !== '' ? trim((string) $payload['title']) : 'Member Statement',
            'chama_name' => (string) ($chama['name'] ?? 'Chama'),
            'member_name' => $memberName,
            'member_joined_at' => (string) ($member['joined_at'] ?? ''),
            'filters' => $filters,
        ];
    }
}
