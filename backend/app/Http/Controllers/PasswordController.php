<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use App\Http\Requests\ForgotPasswordRequest;
use App\Http\Requests\ResetPasswordRequest;
use App\Models\User;
use App\Support\SecurityAudit;
use App\Support\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PasswordController extends Controller
{
    /**
     * Change the authenticated user's password and revoke all active tokens.
     */
    public function change(ChangePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validated();

        $revoked = DB::transaction(function () use ($user, $data): int {
            $user->forceFill([
                'password' => Hash::make($data['password']),
                'remember_token' => Str::random(60),
            ])->save();

            return $user->tokens()->delete();
        });

        SecurityAudit::record(
            'auth.password_changed',
            'success',
            ['revoked_tokens' => $revoked],
            $user->tenant_id,
            $user->id,
            $request,
            'warning',
        );

        return response()->json([
            'message' => 'Contraseña actualizada. Debes iniciar sesión nuevamente.',
        ]);
    }

    /**
     * Issue a password reset token without disclosing account existence.
     */
    public function forgot(ForgotPasswordRequest $request): JsonResponse
    {
        $email = $request->validated()['email'];

        $user = app(TenantContext::class)->withoutTenantScope(
            fn (): ?User => User::where('email', $email)->first(),
        );

        if ($user !== null && $user->activo) {
            Password::broker()->createToken($user);

            SecurityAudit::record(
                'auth.password_reset_requested',
                'success',
                [],
                $user->tenant_id,
                $user->id,
                $request,
            );
        }

        return response()->json([
            'message' => 'Si el correo está registrado y activo, recibirás instrucciones para restablecer tu contraseña.',
        ]);
    }

    /**
     * Reset password with a valid broker token and revoke all active sessions.
     */
    public function reset(ResetPasswordRequest $request): JsonResponse
    {
        $data = $request->validated();

        $status = app(TenantContext::class)->withoutTenantScope(
            fn (): string => Password::broker()->reset(
                $data,
                function (User $user, string $password) use ($request): void {
                    if (! $user->activo) {
                        return;
                    }

                    $revoked = DB::transaction(function () use ($user, $password): int {
                        $user->forceFill([
                            'password' => Hash::make($password),
                            'remember_token' => Str::random(60),
                        ])->save();

                        return $user->tokens()->delete();
                    });

                    SecurityAudit::record(
                        'auth.password_reset',
                        'success',
                        ['revoked_tokens' => $revoked],
                        $user->tenant_id,
                        $user->id,
                        $request,
                        'warning',
                    );
                },
            ),
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => 'No fue posible restablecer la contraseña con el token proporcionado.',
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return response()->json([
            'message' => 'Contraseña restablecida. Ya puedes iniciar sesión.',
        ]);
    }
}
