<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\ReportService;

final class BalanceSheetApiController extends Controller
{
    public function show(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []], 422);
        }

        $this->json([
            'data' => (new ReportService())->balanceSheet((int) $chama['id']),
        ]);
    }
}
