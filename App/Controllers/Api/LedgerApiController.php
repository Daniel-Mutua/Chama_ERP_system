<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Models\Transaction;

final class LedgerApiController extends Controller
{
    public function index(Request $request): never
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            $this->json(['message' => 'No active chama selected.', 'data' => []]);
        }

        $memberId = $request->input('member_id');
        $sourceType = trim((string) $request->input('source_type', ''));

        $this->json([
            'data' => (new Transaction())->listByChama(
                (int) $chama['id'],
                $memberId !== null && $memberId !== '' ? (int) $memberId : null,
                $sourceType !== '' ? $sourceType : null
            ),
        ]);
    }
}
