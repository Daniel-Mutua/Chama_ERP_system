<?php

declare(strict_types=1);

require __DIR__ . '/../bootstrap/app.php';

use App\Models\Member;
use App\Services\MemberAccessService;

$chamaId = isset($argv[1]) ? (int) $argv[1] : 0;
$resetPasswords = in_array('--reset-passwords', $argv, true);

if ($chamaId <= 0) {
    fwrite(STDERR, "Usage: php scripts/sync_member_access.php <chama_id>\n");
    exit(1);
}

$service = new MemberAccessService();
$summary = $service->ensureAccountsForChama($chamaId);

if ($resetPasswords) {
    $summary['temporary_password_resets'] = $service->resetTemporaryPasswordsForChama($chamaId);
}
$members = (new Member())->listByChama($chamaId);

$rows = array_map(static function (array $member): array {
    return [
        'id' => (int) $member['id'],
        'full_name' => $member['full_name'],
        'access_role' => $member['access_role'],
        'status' => $member['status'],
        'portal_ready' => !empty($member['user_id']),
        'login_identifier' => $member['phone'] ?: $member['email'],
    ];
}, $members);

echo json_encode([
    'summary' => $summary,
    'members' => $rows,
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;
