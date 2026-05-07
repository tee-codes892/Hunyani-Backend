<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Mail\WelcomeUserMail;
use App\Models\Employee;
use App\Models\User;
use App\Support\ApiAuthResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class RegisteredUserController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $request->merge([
            'email' => strtolower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'department' => ['required', 'string', 'max:255'],
            'position' => ['required', 'string', 'max:255'],
            'employee_id' => ['required', 'string', 'max:100', Rule::unique('employees', 'employee_id')],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:500'],
            'emergency_contact' => ['nullable', 'string', 'max:255'],
            'emergency_phone' => ['nullable', 'string', 'max:50'],
        ]);

        $email = $validated['email'];

        $user = null;
        $plainToken = null;

        DB::transaction(function () use (&$user, &$plainToken, $validated, $email) {
            $displayName = trim($validated['first_name'].' '.$validated['last_name']);

            $user = User::query()->create([
                'name' => $displayName !== '' ? $displayName : $email,
                'email' => $email,
                'password' => Hash::make($validated['password']),
            ]);

            Employee::query()->create([
                'id' => $user->id,
                'user_id' => $user->id,
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $email,
                'phone' => $validated['phone'],
                'department' => $validated['department'],
                'position' => $validated['position'],
                'employee_id' => $validated['employee_id'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'address' => $validated['address'] ?? null,
                'emergency_contact' => $validated['emergency_contact'] ?? null,
                'emergency_phone' => $validated['emergency_phone'] ?? null,
                'role' => 'hr',
                'has_account' => true,
                'account_created_at' => now(),
                'has_changed_password' => true,
                'needs_password_reset' => false,
                'account_exists' => true,
                'first_login' => false,
                'password_set' => true,
                'password_set_at' => now(),
                'password_changed_at' => now(),
                'leave_balance' => 0,
            ]);

            $plainToken = $user->createToken('auth')->plainTextToken;
        });

        Mail::to($user->email)->send(new WelcomeUserMail($user));

        return ApiAuthResponse::withToken($user, $plainToken, 201);
    }
}
