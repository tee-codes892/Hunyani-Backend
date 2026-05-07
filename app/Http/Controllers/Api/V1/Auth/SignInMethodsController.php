<?php

namespace App\Http\Controllers\Api\V1\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignInMethodsController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $email = strtolower(trim($request->string('email')->toString()));
        $exists = User::query()->whereRaw('LOWER(email) = ?', [$email])->exists();

        return response()->json([
            'email' => $email,
            'has_password_provider' => $exists,
        ]);
    }
}
