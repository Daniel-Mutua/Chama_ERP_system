<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Services\ComplianceService;
use RuntimeException;

final class ComplianceController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing compliance settings.');
            $this->redirect('/chama');
        }

        $this->view('compliance/index', [
            'pageTitle' => 'Compliance',
            'chama' => $chama,
            'dashboard' => (new ComplianceService())->dashboard((int) $chama['id']),
        ]);
    }

    public function save(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama === null) {
            Session::flash('error', 'Create a chama first before managing compliance settings.');
            $this->redirect('/chama');
        }

        $payload = $request->only([
            'privacy_notice',
            'privacy_version',
            'odpc_registration_status',
            'odpc_registration_number',
            'data_retention_months',
            'breach_contact_name',
            'breach_contact_email',
            'breach_contact_phone',
            'member_consent_required',
        ]);
        $errors = Validator::validate($payload, [
            'privacy_notice' => 'required|min:10',
            'privacy_version' => 'required|min:1',
            'odpc_registration_status' => 'required|in:not_started,in_progress,registered,exempt',
            'data_retention_months' => 'required|numeric',
        ]);

        if (!empty($errors)) {
            Session::flash('errors', $errors);
            Session::flashInput($payload);
            $this->redirect('/compliance');
        }

        try {
            (new ComplianceService())->save((int) $chama['id'], (int) Auth::id(), $payload);
            Session::flash('success', 'Compliance settings updated.');
        } catch (RuntimeException $exception) {
            Session::flash('error', $exception->getMessage());
            Session::flashInput($payload);
        }

        $this->redirect('/compliance');
    }

    public function acceptPrivacy(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();
        $member = Auth::member();

        if ($chama !== null && $member !== null) {
            (new ComplianceService())->recordConsent((int) $chama['id'], (int) $member['id'], (int) Auth::id());
            Session::flash('success', 'Privacy notice accepted.');
        }

        $this->redirect('/member-portal');
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }
    }
}
