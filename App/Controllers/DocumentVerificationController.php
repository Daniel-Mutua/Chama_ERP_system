<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Services\DocumentVerificationService;

final class DocumentVerificationController extends Controller
{
    public function show(Request $request): void
    {
        $verification = (new DocumentVerificationService())->findByCode((string) $request->route('code'));

        if ($verification === null) {
            http_response_code(404);
        }

        $this->view('document-verifications/show', [
            'pageTitle' => 'Document Verification',
            'verification' => $verification,
        ], 'layouts/guest');
    }
}
