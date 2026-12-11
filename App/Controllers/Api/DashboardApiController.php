<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\DashboardService;

final class DashboardApiController extends Controller
{
    public function summary(\App\Core\Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json([
                'message' => 'No active chama selected.',
                'summary' => null,
            ]);
        }

        $this->json([
            'chama' => $chama,
            'summary' => (new DashboardService())->summary((int) $chama['id']),
        ]);
    }
}
