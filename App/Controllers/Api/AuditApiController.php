<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\LedgerIntegrityService;

final class AuditApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json([
                'message' => 'No active chama selected.',
                'report' => null,
            ], 422);
        }

        $this->json([
            'chama' => $chama,
            'report' => (new LedgerIntegrityService())->verify((int) $chama['id']),
        ]);
    }
}
