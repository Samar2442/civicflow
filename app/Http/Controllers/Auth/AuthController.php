<?php

namespace App\Http\Controllers\Auth;

use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterCitizenRequest;
use App\Models\Municipality;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            $this->auditLogger->log(
                action: 'auth.login_failed',
                metadata: ['email' => $request->input('email')],
                request: $request,
            );

            return back()->withErrors(['email' => 'Invalid credentials provided.'])->onlyInput('email');
        }

        /** @var User $user */
        $user = Auth::user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['email' => 'This account has been deactivated.']);
        }

        $request->session()->regenerate();
        $request->session()->put('mfa_verified', ! $user->mfa_enabled);

        $user->forceFill(['last_login_at' => now()])->save();

        $this->auditLogger->log(
            action: 'auth.login_succeeded',
            actor: $user,
            auditable: $user,
            request: $request,
        );

        if ($user->mfa_enabled) {
            return redirect()->route('mfa.challenge');
        }

        $primaryRole = $user->primaryRoleSlug();

        return redirect()->intended(
            $primaryRole ? route($primaryRole->dashboardRoute()) : route('dashboard')
        );
    }

    public function showRegister(): View
    {
        $municipalities = Municipality::where('is_active', true)->orderBy('name')->get();

        return view('auth.register', compact('municipalities'));
    }

    public function registerCitizen(RegisterCitizenRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::create([
                'municipality_id' => $request->integer('municipality_id'),
                'name' => $request->string('name')->toString(),
                'email' => $request->string('email')->toString(),
                'phone' => $request->input('phone'),
                'password' => Hash::make($request->string('password')->toString()),
                'is_active' => true,
            ]);

            $citizenRole = Role::where('slug', RoleSlug::CITIZEN->value)->firstOrFail();

            $user->roles()->attach($citizenRole->id, [
                'municipality_id' => $user->municipality_id,
            ]);

            $this->auditLogger->log(
                action: 'auth.citizen_registered',
                actor: $user,
                auditable: $user,
                request: $request,
            );

            return $user;
        });

        Auth::login($user);
        $request->session()->regenerate();
        $request->session()->put('mfa_verified', true);

        return redirect()->route(RoleSlug::CITIZEN->dashboardRoute());
    }

    public function logout(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user) {
            $this->auditLogger->log(
                action: 'auth.logout',
                actor: $user,
                auditable: $user,
                request: $request,
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
