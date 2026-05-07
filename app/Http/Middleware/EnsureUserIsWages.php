<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsWages
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $employee = $user ? Employee::forUser($user) : null;

        if (! $employee || ! $employee->isWages()) {
            return response()->json([
                'message' => 'This action requires a Wages account.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}

