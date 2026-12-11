<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Models\DocumentVerification;
use PDOException;
use RuntimeException;

final class DocumentVerificationService
{
    private const SUPPORTED_REPORT_TYPES = [
        'balance_sheet',
        'ledger',
        'cashbook',
        'member_statement',
    ];

    private DocumentVerification $documentVerifications;
    private ActivityLogService $activityLogService;

    public function __construct()
    {
        $this->documentVerifications = new DocumentVerification();
        $this->activityLogService = new ActivityLogService();
    }

    public function issue(int $chamaId, int $userId, array $payload): array
    {
        $reportType = $this->normalizeReportType((string) ($payload['report_type'] ?? ''));

        if (!in_array($reportType, self::SUPPORTED_REPORT_TYPES, true)) {
            throw new RuntimeException('Unsupported document type.');
        }

        $documentTitle = $this->normalizeTitle((string) ($payload['title'] ?? ''), $reportType);
        $scopeLabel = $this->scopeLabel($reportType, $payload);
        $periodFrom = $this->normalizeDate((string) ($payload['period_from'] ?? ''));
        $periodTo = $this->normalizeDate((string) ($payload['period_to'] ?? ''));
        $asAtDate = $this->normalizeDate((string) ($payload['as_at'] ?? ''));
        $payloadJson = $this->encodePayload($payload);

        for ($attempt = 0; $attempt < 6; $attempt++) {
            $verificationCode = $this->generateVerificationCode();
            $verificationUrl = $this->verificationUrl($verificationCode);

            try {
                $recordId = Database::transaction(function () use (
                    $chamaId,
                    $userId,
                    $reportType,
                    $documentTitle,
                    $verificationCode,
                    $verificationUrl,
                    $scopeLabel,
                    $periodFrom,
                    $periodTo,
                    $asAtDate,
                    $payloadJson
                ): int {
                    $documentVerificationId = $this->documentVerifications->create([
                        'chama_id' => $chamaId,
                        'created_by_user_id' => $userId,
                        'report_type' => $reportType,
                        'document_title' => $documentTitle,
                        'verification_code' => $verificationCode,
                        'verification_url' => $verificationUrl,
                        'scope_label' => $scopeLabel,
                        'period_from' => $periodFrom,
                        'period_to' => $periodTo,
                        'as_at_date' => $asAtDate,
                        'payload_json' => $payloadJson,
                        'is_active' => 1,
                    ]);

                    $this->activityLogService->log([
                        'chama_id' => $chamaId,
                        'user_id' => $userId,
                        'category' => 'reporting',
                        'action' => 'document_verification_issued',
                        'severity' => 'info',
                        'subject_type' => 'document_verification',
                        'subject_id' => $documentVerificationId,
                        'message' => $documentTitle . ' verification code issued.',
                        'context' => [
                            'report_type' => $reportType,
                            'verification_code' => $verificationCode,
                            'scope_label' => $scopeLabel,
                        ],
                    ]);

                    return $documentVerificationId;
                });

                return [
                    'id' => $recordId,
                    'verification_code' => $verificationCode,
                    'verification_url' => $verificationUrl,
                    'issued_on' => date('Y-m-d'),
                    'scope_label' => $scopeLabel,
                    'document_title' => $documentTitle,
                ];
            } catch (PDOException $exception) {
                if ($this->isDuplicateCodeException($exception)) {
                    continue;
                }

                throw $exception;
            }
        }

        throw new RuntimeException('Unable to issue a unique verification code. Please try again.');
    }

    public function findByCode(string $verificationCode): ?array
    {
        $normalizedCode = strtoupper(trim($verificationCode));

        if (!preg_match('/^[A-Z]{10}$/', $normalizedCode)) {
            return null;
        }

        $record = $this->documentVerifications->findByCode($normalizedCode);

        if ($record === null) {
            return null;
        }

        $record['payload'] = $this->decodePayload((string) ($record['payload_json'] ?? ''));

        return $record;
    }

    private function normalizeReportType(string $reportType): string
    {
        return strtolower(trim($reportType));
    }

    private function normalizeTitle(string $title, string $reportType): string
    {
        $normalized = trim($title);

        if ($normalized !== '') {
            return $normalized;
        }

        return match ($reportType) {
            'balance_sheet' => 'Balance Sheet',
            'ledger' => 'General Ledger',
            'cashbook' => 'Cash Book',
            default => 'Accounting Report',
        };
    }

    private function scopeLabel(string $reportType, array $payload): ?string
    {
        return match ($reportType) {
            'balance_sheet' => ($asAt = $this->normalizeDate((string) ($payload['as_at'] ?? ''))) !== null
                ? 'As at ' . format_date($asAt, 'd M Y')
                : null,
            'ledger' => $this->ledgerScopeLabel($payload),
            'cashbook' => $this->cashbookScopeLabel($payload),
            'member_statement' => $this->memberStatementScopeLabel($payload),
            default => null,
        };
    }

    private function ledgerScopeLabel(array $payload): ?string
    {
        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $member = trim((string) ($filters['member'] ?? ''));
        $type = trim((string) ($filters['type'] ?? ''));
        $parts = [];

        if ($member !== '') {
            $parts[] = 'Member: ' . $member;
        }

        if ($type !== '') {
            $parts[] = 'Type: ' . $type;
        }

        return $parts !== [] ? implode(' | ', $parts) : null;
    }

    private function cashbookScopeLabel(array $payload): ?string
    {
        $periodFrom = $this->normalizeDate((string) ($payload['period_from'] ?? ''));
        $periodTo = $this->normalizeDate((string) ($payload['period_to'] ?? ''));
        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $parts = [];

        if ($periodFrom !== null && $periodTo !== null) {
            $parts[] = format_date($periodFrom, 'd M Y') . ' to ' . format_date($periodTo, 'd M Y');
        }

        foreach ([
            'Member' => (string) ($filters['member'] ?? ''),
            'Type' => (string) ($filters['type'] ?? ''),
            'Method' => (string) ($filters['payment_method'] ?? ''),
        ] as $label => $value) {
            $normalized = trim($value);

            if ($normalized !== '') {
                $parts[] = $label . ': ' . $normalized;
            }
        }

        return $parts !== [] ? implode(' | ', $parts) : null;
    }

    private function memberStatementScopeLabel(array $payload): ?string
    {
        $filters = is_array($payload['filters'] ?? null) ? $payload['filters'] : [];
        $member = trim((string) ($filters['member'] ?? ($payload['member_name'] ?? '')));
        $periodFrom = $this->normalizeDate((string) ($payload['period_from'] ?? ''));
        $periodTo = $this->normalizeDate((string) ($payload['period_to'] ?? ''));
        $allTime = $this->booleanLike($payload['all_time'] ?? false);
        $parts = [];

        if ($member !== '') {
            $parts[] = 'Member: ' . $member;
        }

        if ($allTime) {
            $parts[] = 'Period: All time';
        } elseif ($periodFrom !== null && $periodTo !== null) {
            $parts[] = 'Period: ' . format_date($periodFrom, 'd M Y') . ' to ' . format_date($periodTo, 'd M Y');
        }

        return $parts !== [] ? implode(' | ', $parts) : null;
    }

    private function normalizeDate(string $value): ?string
    {
        $normalized = trim($value);

        if ($normalized === '') {
            return null;
        }

        $date = \DateTimeImmutable::createFromFormat('Y-m-d', $normalized);

        if ($date === false || $date->format('Y-m-d') !== $normalized) {
            return null;
        }

        return $normalized;
    }

    private function encodePayload(array $payload): string
    {
        $encoded = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($encoded === false) {
            throw new RuntimeException('The document payload could not be encoded.');
        }

        return $encoded;
    }

    private function decodePayload(string $payloadJson): array
    {
        if ($payloadJson === '') {
            return [];
        }

        $decoded = json_decode($payloadJson, true);

        return is_array($decoded) ? $decoded : [];
    }

    private function generateVerificationCode(): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';
        $code = '';

        for ($index = 0; $index < 10; $index++) {
            $code .= $alphabet[random_int(0, 25)];
        }

        return $code;
    }

    private function verificationUrl(string $verificationCode): string
    {
        $baseUrl = $this->withoutPort(rtrim(resolved_shareable_app_url((string) env('APP_URL', '')), '/'));

        return $baseUrl . '/documents/verify/' . rawurlencode($verificationCode);
    }

    private function withoutPort(string $url): string
    {
        $parts = parse_url($url);

        if ($parts === false || empty($parts['host'])) {
            return $url;
        }

        $scheme = (string) ($parts['scheme'] ?? request_scheme());
        $host = format_url_host((string) $parts['host']);
        $path = (string) ($parts['path'] ?? '');

        return rtrim($scheme . '://' . $host . $path, '/');
    }

    private function isDuplicateCodeException(PDOException $exception): bool
    {
        return str_contains(strtolower($exception->getMessage()), 'duplicate entry');
    }

    private function booleanLike(mixed $value): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        return in_array(strtolower(trim((string) $value)), ['1', 'true', 'yes', 'on'], true);
    }
}
