<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Mail\FirstLoginOtpMail;
use App\Models\Employee;
use App\Models\User;
use App\Support\ApiAuthResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Validation\Rules\Password as PasswordRule;

class FirstLoginController extends Controller
{
    private const OTP_TTL_MINUTES = 10;

    private const VERIFIED_TOKEN_TTL_MINUTES = 15;

    public function start(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'resend' => ['sometimes', 'boolean'],
        ]);

        $email = strtolower(trim($request->string('email')->toString()));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $employee = $user
            ? Employee::forUser($user)
            : Employee::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        $resend = (bool) $request->boolean('resend');

        // Backfill support for legacy employee rows created before account auto-provisioning.
        if (! $user && $employee) {
            $displayName = trim($employee->first_name.' '.$employee->last_name);
            $user = User::query()->create([
                'name' => $displayName !== '' ? $displayName : $email,
                'email' => $email,
                'password' => Hash::make('password'),
            ]);

            $employee->forceFill([
                'user_id' => $user->id,
                'has_account' => true,
                'account_exists' => true,
                'account_created_at' => $employee->account_created_at ?? now(),
                'first_login' => true,
                'has_changed_password' => false,
                'needs_password_reset' => false,
                'password_set' => false,
            ])->save();
        }

        if (! $user || ! $employee || ! $employee->first_login) {
            return response()->json([
                'first_login' => false,
                'message' => 'Proceed with normal login.',
            ]);
        }

        $existingPayload = Cache::get($this->otpKey($email));
        $code = null;

        // Reuse the same unexpired OTP unless caller explicitly requests resend.
        if (! $resend && is_array($existingPayload) && ! empty($existingPayload['code_hash'])) {
            return response()->json([
                'first_login' => true,
                'message' => 'A verification code was already sent. Please check your email.',
            ]);
        }

        $code = (string) random_int(100000, 999999);
        $expiresAt = now()->addMinutes(self::OTP_TTL_MINUTES);

        Cache::put($this->otpKey($email), [
            'code_hash' => Hash::make($code),
            'expires_at' => $expiresAt->toIso8601String(),
            'verified' => false,
        ], $expiresAt);

        try {
            Mail::to($email)->send(new FirstLoginOtpMail($user, $code, self::OTP_TTL_MINUTES));
        } catch (Throwable $e) {
            Log::error('Failed to send first-login OTP email.', [
                'email' => $email,
                'error' => $e->getMessage(),
            ]);

            // Keep flow usable in development when SMTP provider is down.
            if ((bool) config('app.debug')) {
                return response()->json([
                    'first_login' => true,
                    'message' => 'Email delivery failed on this environment. Use the preview OTP to continue.',
                    'otp_preview' => $code,
                    'delivery_failed' => true,
                ]);
            }

            return response()->json([
                'first_login' => true,
                'message' => 'Unable to deliver OTP email right now. Please try again.',
                'code' => 'OTP_DELIVERY_FAILED',
            ], 503);
        }

        return response()->json([
            'first_login' => true,
            'message' => 'A verification code has been sent to your email.',
        ]);
    }

    public function verify(Request $request): JsonResponse
    {
        $request->merge([
            'code' => preg_replace('/\D+/', '', (string) $request->input('code', '')),
        ]);

        $request->validate([
            'email' => ['required', 'email'],
            'code' => ['required', 'digits:6'],
        ]);

        $email = strtolower(trim($request->string('email')->toString()));
        $payload = Cache::get($this->otpKey($email));

        if (! is_array($payload) || empty($payload['code_hash'])) {
            return $this->invalidCodeResponse();
        }

        if (! Hash::check((string) $request->input('code'), (string) $payload['code_hash'])) {
            return $this->invalidCodeResponse();
        }

        $verificationToken = Str::random(64);
        $verifiedExpiry = now()->addMinutes(self::VERIFIED_TOKEN_TTL_MINUTES);

        Cache::put($this->verifiedTokenKey($email), [
            'token' => hash('sha256', $verificationToken),
        ], $verifiedExpiry);

        Cache::put($this->otpKey($email), [
            'code_hash' => $payload['code_hash'],
            'expires_at' => $payload['expires_at'] ?? now()->toIso8601String(),
            'verified' => true,
        ], now()->addMinutes(1));

        return response()->json([
            'verified' => true,
            'verification_token' => $verificationToken,
            'message' => 'Code verified successfully.',
        ]);
    }

    public function setPassword(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
            'code' => ['nullable', 'digits:6'],
            'verification_token' => ['nullable', 'string'],
            'password' => ['required', 'confirmed', PasswordRule::min(6)],
        ]);

        $email = strtolower(trim($request->string('email')->toString()));

        if (! $request->filled('code') && ! $request->filled('verification_token')) {
            return response()->json([
                'message' => 'Verification code or verification token is required.',
                'code' => 'VALIDATION_ERROR',
                'errors' => [
                    'code' => ['Verification code or verification token is required.'],
                ],
            ], 422);
        }

        if ($request->filled('verification_token')) {
            $verified = Cache::get($this->verifiedTokenKey($email));
            if (! is_array($verified) || empty($verified['token'])) {
                return $this->invalidCodeResponse();
            }
            $incoming = hash('sha256', (string) $request->input('verification_token'));
            if (! hash_equals((string) $verified['token'], $incoming)) {
                return $this->invalidCodeResponse();
            }
        } else {
            $payload = Cache::get($this->otpKey($email));
            if (! is_array($payload) || empty($payload['code_hash'])) {
                return $this->invalidCodeResponse();
            }
            if (! Hash::check((string) $request->input('code'), (string) $payload['code_hash'])) {
                return $this->invalidCodeResponse();
            }
        }

        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->first();
        if (! $user) {
            return $this->invalidCodeResponse();
        }

        $employee = Employee::forUser($user);
        if (! $employee || ! $employee->first_login) {
            return response()->json([
                'message' => 'First-time login setup is not required for this account.',
                'code' => 'FIRST_LOGIN_NOT_REQUIRED',
            ], 422);
        }

        DB::transaction(function () use ($request, $user, $employee): void {
            $user->forceFill([
                'password' => Hash::make((string) $request->input('password')),
                'remember_token' => Str::random(60),
            ])->save();

            $employee->forceFill([
                'first_login' => false,
                'has_changed_password' => true,
                'needs_password_reset' => false,
                'password_set' => true,
                'password_set_at' => now(),
                'password_changed_at' => now(),
                'account_exists' => true,
                'has_account' => true,
                'account_created_at' => $employee->account_created_at ?? now(),
                'last_login_at' => now(),
            ])->save();
        });

        Cache::forget($this->otpKey($email));
        Cache::forget($this->verifiedTokenKey($email));

        $token = $user->createToken('auth')->plainTextToken;

        return ApiAuthResponse::withToken($user, $token);
    }

    private function invalidCodeResponse(): JsonResponse
    {
        return response()->json([
            'message' => 'The verification code is invalid or expired.',
            'code' => 'INVALID_FIRST_LOGIN_CODE',
            'errors' => [
                'code' => ['The verification code is invalid or expired.'],
            ],
        ], 422);
    }

    private function otpKey(string $email): string
    {
        return 'first_login_otp:'.sha1($email);
    }

    private function verifiedTokenKey(string $email): string
    {
        return 'first_login_verified:'.sha1($email);
    }
}
