<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class HealthController extends Controller
{
    public function show(): JsonResponse
    {
        try {
            DB::connection()->getPdo();
            $database = true;
        } catch (\Throwable) {
            $database = false;
        }

        return response()->json([
            'status' => 'ok',
            'database' => $database,
            'time' => now()->toIso8601String(),
        ]);
    }
}
