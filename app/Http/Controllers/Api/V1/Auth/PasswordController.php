<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Mail\PasswordResetCodeMail;
use App\Mail\PasswordChangedMail;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;

class PasswordController extends Controller
{
    private const RESET_CODE_TTL_MINUTES = 15;

    public function forgot(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = strtolower(trim($request->string('email')->toString()));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();

        if ($user) {
            $code = (string) random_int(100000, 999999);

            Cache::put($this->resetCodeCacheKey($email), [
                'code_hash' => Hash::make($code),
                'expires_at' => now()->addMinutes(self::RESET_CODE_TTL_MINUTES)->toIso8601String(),
            ], now()->addMinutes(self::RESET_CODE_TTL_MINUTES));

            Mail::to($email)->send(new PasswordResetCodeMail($user, $code, self::RESET_CODE_TTL_MINUTES));
        }

        return response()->json([
            'message' => 'If an account exists for that email, a reset code has been sent.',
        ]);
    }

    public function reset(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required_without:token', 'nullable', 'digits:6'],
            'token' => ['required_without:code', 'nullable', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(6)],
        ]);

        $email = strtolower(trim($request->string('email')->toString()));

        if ($request->filled('code')) {
            $payload = Cache::get($this->resetCodeCacheKey($email));
            if (! is_array($payload) || empty($payload['code_hash']) || ! Hash::check((string) $request->input('code'), (string) $payload['code_hash'])) {
                return response()->json([
                    'message' => 'The reset code is invalid or expired.',
                    'code' => 'INVALID_RESET_CODE',
                    'errors' => ['code' => ['The reset code is invalid or expired.']],
                ], 422);
            }

            $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
            if (! $user) {
                return response()->json([
                    'message' => 'The reset code is invalid or expired.',
                    'code' => 'INVALID_RESET_CODE',
                    'errors' => ['code' => ['The reset code is invalid or expired.']],
                ], 422);
            }

            $this->applyNewPassword($user, (string) $request->input('password'));
            Cache::forget($this->resetCodeCacheKey($email));

            return response()->json(['message' => 'Password reset successfully.']);
        }

        $status = Password::reset(
            [
                'email' => $email,
                'password' => $request->input('password'),
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $request->input('token'),
            ],
            function ($user, $password) {
                $this->applyNewPassword($user, $password);
                event(new PasswordReset($user));
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            return response()->json([
                'message' => __($status),
                'code' => 'INVALID_RESET_TOKEN',
                'errors' => ['email' => [__($status)]],
            ], 422);
        }

        return response()->json(['message' => __($status)]);
    }

    public function change(Request $request): JsonResponse
    {
        $request->validate([
            'current_password' => ['required', 'string'],
            'new_password' => ['required', 'confirmed', PasswordRule::min(6)],
        ]);

        $user = $request->user();

        if (! Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['The current password is incorrect.'],
            ]);
        }

        $user->forceFill([
            'password' => Hash::make($request->input('new_password')),
        ])->save();

        Mail::to($user->email)->send(new PasswordChangedMail($user));

        $employee = Employee::forUser($user);
        if ($employee) {
            $employee->forceFill([
                'has_changed_password' => true,
                'password_changed_at' => now(),
                'needs_password_reset' => false,
                'first_login' => false,
            ])->save();
        }

        return response()->json(['message' => 'Password updated successfully.']);
    }

    private function resetCodeCacheKey(string $email): string
    {
        return 'password_reset_code:'.sha1($email);
    }

    private function applyNewPassword(User $user, string $password): void
    {
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();

        $employee = Employee::forUser($user);
        if ($employee) {
            $employee->forceFill([
                'needs_password_reset' => false,
                'password_changed_at' => now(),
                'has_changed_password' => true,
                'first_login' => false,
            ])->save();
        }

        Mail::to($user->email)->send(new PasswordChangedMail($user));
    }
}
