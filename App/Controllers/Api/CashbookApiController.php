<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Services\CashbookService;

final class CashbookApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []], 422);
        }

        $service = new CashbookService();
        $payload = $service->data((int) $chama['id'], $request->only([
            'date_from',
            'date_to',
            'member_id',
            'source_type',
            'payment_method',
        ]));

        $this->json([
            'data' => $payload,
        ]);
    }
}
