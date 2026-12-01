<?php

declare(strict_types=1);

namespace App\Controllers\Auth;

use App\Application\Business\InvitationService;
use App\Engine\Auth;
use App\Engine\FormState;
use App\Engine\Mailer;
use App\Engine\Request;
use App\Engine\Response;
use App\Engine\View;
use App\Middleware\CsrfMiddleware;

/**
 * Team invitation landing page.
 *
 * GET  /admin/invitation?token=…  → confirm page (does not spend the token, so
 *                                    mail scanners that prefetch links cannot use it up)
 * POST /admin/invitation          → spends the token and sends a sign-in code
 */
final class InvitationController
{
    public function show(Request $request): Response
    {
        Auth::startSession();
        $token = $request->string('token');
        $invitation = InvitationService::pending($token);
        if ($invitation === null) {
            return $this->page(['error' => __('auth.invitation_invalid')], 410);
        }
        if (!Mailer::isConfigured()) {
            return $this->page(['error' => __('auth.passwordless_unavailable')], 503);
        }

        return $this->page(['token' => $token, 'invitation' => $invitation]);
    }

    public function accept(Request $request): Response
    {
        Auth::startSession();
        if (!Mailer::isConfigured()) {
            return $this->page(['error' => __('auth.passwordless_unavailable')], 503);
        }
        $result = InvitationService::accept($request->string('token'), $request->ip());
        if ($result === null) {
            return $this->page(['error' => __('auth.invitation_invalid')], 410);
        }
        if (!$result['sent']) {
            FormState::toast('error', __('auth.send_failed'));
            return Response::redirect('/admin/login');
        }
        FormState::toast('success', __('auth.code_sent'));

        return Response::redirect('/admin/login/verify-code?email=' . urlencode($result['email']));
    }

    /** @param array{error?: string, token?: string, invitation?: array{email: string, business: string}} $data */
    private function page(array $data, int $status = 200): Response
    {
        return View::response('auth.invitation', [
            'csrfToken' => CsrfMiddleware::generateToken(),
            'error' => $data['error'] ?? null,
            'token' => $data['token'] ?? '',
            'invitation' => $data['invitation'] ?? null,
        ], $status);
    }
}
