<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\RequestContext;
use App\Models\ActivityLog;

final class ActivityLogService
{
    private ActivityLog $activityLogs;

    public function __construct()
    {
        $this->activityLogs = new ActivityLog();
    }

    public function log(array $data): int
    {
        $context = $data['context'] ?? null;

        return $this->activityLogs->create([
            'chama_id' => $data['chama_id'] ?? Auth::activeChamaId(),
            'user_id' => $data['user_id'] ?? Auth::id(),
            'member_id' => $data['member_id'] ?? null,
            'category' => $data['category'] ?? 'system',
            'action' => $data['action'],
            'severity' => $data['severity'] ?? 'info',
            'subject_type' => $data['subject_type'] ?? null,
            'subject_id' => $data['subject_id'] ?? null,
            'request_id' => $data['request_id'] ?? RequestContext::requestId(),
            'ip_address' => $data['ip_address'] ?? RequestContext::ipAddress(),
            'message' => $data['message'],
            'context_json' => $context !== null
                ? json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                : null,
        ]);
    }

    public function recent(?int $chamaId, int $limit = 80): array
    {
        return $this->activityLogs->listByChama($chamaId, $limit);
    }
}
