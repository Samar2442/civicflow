<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\MfaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MfaController extends Controller
{
    public function __construct(
        private readonly MfaService $mfaService,
    ) {}

    public function showSetup(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $secret = $request->session()->get('mfa_pending_secret') ?? $this->mfaService->generateSecret();
        $request->session()->put('mfa_pending_secret', $secret);

        $qrSvg = $this->mfaService->getQrCodeSvg($user, $secret);

        return view('auth.mfa-setup', [
            'user' => $user,
            'secret' => $secret,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function enable(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:16'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $secret = $request->session()->get('mfa_pending_secret');

        if (! $secret) {
            return redirect()->route('mfa.setup')->withErrors(['code' => 'MFA setup session expired. Please try again.']);
        }

        try {
            $recoveryCodes = $this->mfaService->enableForUser($user, $secret, $request->string('code')->toString());
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['code' => $e->getMessage()]);
        }

        $request->session()->forget('mfa_pending_secret');
        $request->session()->put('mfa_verified', true);

        return redirect()->route('dashboard')->with('recovery_codes', $recoveryCodes);
    }

    public function showChallenge(): View
    {
        return view('auth.mfa-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:20'],
        ]);

        /** @var User $user */
        $user = $request->user();

        if (! $this->mfaService->verifyUserChallenge($user, $request->string('code')->toString())) {
            return back()->withErrors(['code' => 'Invalid MFA or recovery code.']);
        }

        $request->session()->put('mfa_verified', true);
        $primaryRole = $user->primaryRoleSlug();

        return redirect()->intended(
            $primaryRole ? route($primaryRole->dashboardRoute()) : route('dashboard')
        );
    }

    public function disable(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        /** @var User $user */
        $user = $request->user();
        $this->mfaService->disableForUser($user);

        return redirect()->route('dashboard')->with('status', 'MFA has been disabled.');
    }
}
