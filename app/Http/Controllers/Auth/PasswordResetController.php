<?php

namespace App\Http\Controllers\Auth;

use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PasswordResetController
{
    public function __construct(
        private readonly AuditLogService $auditLogService,
    ) {}

    public function requestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = strtolower(trim((string) $request->validated('email')));

        Password::sendResetLink(['email' => $email]);

        return back()->with(
            'status',
            'Si el correo existe en el sistema, recibirás un enlace para restablecer tu contraseña.',
        );
    }

    public function resetForm(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function reset(ResetPasswordRequest $request): RedirectResponse
    {
        $credentials = [
            'token' => (string) $request->validated('token'),
            'email' => strtolower(trim((string) $request->validated('email'))),
            'password' => (string) $request->validated('password'),
            'password_confirmation' => (string) $request->input('password_confirmation'),
        ];

        $ipAddress = $request->ip();

        $status = Password::reset($credentials, function (mixed $user, string $password) use ($ipAddress): void {
            if (! $user instanceof User) {
                return;
            }

            $user->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            $this->auditLogService->record(
                action: 'auth.password_reset',
                entityType: 'Auth',
                entityId: (string) $user->getKey(),
                actor: $user,
                oldValues: null,
                newValues: ['email' => $user->email],
                ipAddress: $ipAddress,
            );
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'Tu contraseña ha sido restablecida. Ya puedes iniciar sesión.');
        }

        return back()
            ->withInput($request->only('email'))
            ->withErrors([
                'email' => 'El enlace de recuperación no es válido o ha expirado.',
            ]);
    }
}
