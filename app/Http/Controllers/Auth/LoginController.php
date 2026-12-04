<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class LoginController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $email = strtolower(trim((string) $request->validated('email')));
        $password = (string) $request->validated('password');

        if (! Auth::attempt(['email' => $email, 'password' => $password], $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Las credenciales ingresadas no son válidas.',
                ]);
        }

        $user = Auth::user();

        if (! $user instanceof User || ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors([
                    'email' => 'Tu cuenta se encuentra desactivada. Contacta al líder de la PMO.',
                ]);
        }

        $request->session()->regenerate();

        $this->auditLogService->record(
            action: 'auth.login',
            entityType: 'Auth',
            entityId: (string) $user->getKey(),
            actor: $user,
            oldValues: null,
            newValues: ['email' => $user->email],
            ipAddress: $request->ip(),
        );

        return redirect()->intended(route('dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->auditLogService->record(
                action: 'auth.logout',
                entityType: 'Auth',
                entityId: (string) $user->getKey(),
                actor: $user,
                oldValues: null,
                newValues: ['email' => $user->email],
                ipAddress: $request->ip(),
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
