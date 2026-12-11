<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\NotificationService;

final class NotificationController extends Controller
{
    public function index(Request $request): void
    {
        $chama = Auth::activeChama();
        $member = Auth::member();

        if ($chama === null || $member === null) {
            Session::flash('error', 'Select a chama before viewing notifications.');
            $this->redirect('/dashboard');
        }

        $service = new NotificationService();
        $isMember = ($member['access_role'] ?? '') === 'member';

        $this->view('notifications/index', [
            'pageTitle' => 'Notifications',
            'chama' => $chama,
            'notifications' => $isMember
                ? $service->forMember((int) $chama['id'], (int) $member['id'], Auth::id())
                : $service->forAdmin((int) $chama['id'], Auth::id()),
            'isMemberPortal' => $isMember,
        ]);
    }

    public function markRead(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();

        if ($chama !== null) {
            (new NotificationService())->markRead((int) $request->route('id'), (int) $chama['id']);
        }

        $this->redirect('/notifications');
    }

    public function markAllRead(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();
        $member = Auth::member();

        if ($chama !== null && $member !== null) {
            $service = new NotificationService();

            if (($member['access_role'] ?? '') === 'member') {
                $service->markAllReadForMember((int) $chama['id'], (int) $member['id'], Auth::id());
            } else {
                $service->markAllReadForAdmin((int) $chama['id']);
            }
        }

        $this->redirect('/notifications');
    }

    public function destroy(Request $request): never
    {
        $this->verifyCsrf();
        $chama = Auth::activeChama();
        $member = Auth::member();
        $userId = Auth::id();

        if ($chama !== null && $member !== null && $userId !== null) {
            $service = new NotificationService();
            $notificationId = (int) $request->route('id');

            if (($member['access_role'] ?? '') === 'member') {
                $service->dismissForMember($notificationId, (int) $chama['id'], (int) $member['id'], (int) $userId);
            } else {
                $service->dismissForAdmin($notificationId, (int) $chama['id'], (int) $userId);
            }
        }

        $this->redirect('/notifications');
    }

    private function verifyCsrf(): void
    {
        if (!Csrf::validate($_POST['_token'] ?? null)) {
            Response::abort(419, 'Your session expired. Please refresh and try again.');
        }
    }
}
