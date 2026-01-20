<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $dbStatus = 'ok';
        $redisStatus = 'ok';

        try {
            DB::connection()->getPdo();
        } catch (\Throwable $e) {
            $dbStatus = 'failed';
        }

        try {
            Redis::connection()->ping();
        } catch (\Throwable $e) {
            $redisStatus = 'failed: ' . json_encode($e->getMessage());
        }

        return response()->json([
            'status' => 'ok',
            'services' => [
                'database' => $dbStatus,
                'redis' => $redisStatus,
            ],
            'timestamp' => now()->toIso8601String(),
        ]);
    }
}
