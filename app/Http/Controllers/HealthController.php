<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');

            return response()->json([
                'status' => 'ok',
                'db' => 'ok',
                'version' => config('pos.version', '0.2.0'),
            ]);
        } catch (Throwable) {
            return response()->json([
                'status' => 'error',
                'db' => 'unavailable',
                'version' => config('pos.version', '0.2.0'),
            ], 503);
        }
    }
}
