<?php

namespace App\Http\Middleware;

use App\Models\Employee;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsHr
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('sanctum')->user() ?? $request->user();
        $employee = $user ? Employee::forUser($user) : null;

        if (! $employee || ! $employee->isHr()) {
            return response()->json([
                'message' => 'This action requires an HR account.',
                'code' => 'FORBIDDEN',
            ], 403);
        }

        return $next($request);
    }
}
