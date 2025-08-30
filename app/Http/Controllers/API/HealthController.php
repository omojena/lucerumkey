<?php

namespace App\Http\Controllers\API;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Cache;

/**
 * @OA\Tag(
 *     name="Health",
 *     description="API Health Check endpoints"
 * )
 */
class HealthController
{
    /**
     * @OA\Get(
     *     path="/api/v1/health",
     *     summary="Health check endpoint",
     *     description="Returns the health status of the API and its dependencies",
     *     tags={"Health"},
     *     @OA\Response(
     *         response=200,
     *         description="API is healthy",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="healthy"),
     *             @OA\Property(property="timestamp", type="string", format="date-time"),
     *             @OA\Property(property="version", type="string", example="1.0.0"),
     *             @OA\Property(property="uptime", type="string"),
     *             @OA\Property(property="services", type="object")
     *         )
     *     ),
     *     @OA\Response(
     *         response=503,
     *         description="API is unhealthy",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="unhealthy"),
     *             @OA\Property(property="errors", type="array", @OA\Items(type="string"))
     *         )
     *     )
     * )
     */
    public function index(Request $request)
    {
        $healthStatus = [
            'status' => 'healthy',
            'timestamp' => now()->toISOString(),
            'version' => config('app.version', '1.0.0'),
            'uptime' => $this->getUptime(),
            'services' => $this->checkServices(),
            'environment' => config('app.env'),
            'memory_usage' => $this->getMemoryUsage(),
        ];

        // Check if any service is down
        $unhealthyServices = collect($healthStatus['services'])
            ->filter(function ($service) {
                return $service['status'] === 'down';
            });

        if ($unhealthyServices->count() > 0) {
            $healthStatus['status'] = 'unhealthy';
            $healthStatus['errors'] = $unhealthyServices->pluck('message')->toArray();

            return response()->json($healthStatus, 503);
        }

        return response()->json($healthStatus, 200);
    }

    /**
     * @OA\Get(
     *     path="/api/v1/health/simple",
     *     summary="Simple health check",
     *     description="Returns a simple health status for load balancers",
     *     tags={"Health"},
     *     @OA\Response(
     *         response=200,
     *         description="API is healthy",
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="status", type="string", example="ok"),
     *             @OA\Property(property="timestamp", type="string", format="date-time")
     *         )
     *     )
     * )
     */
    public function simple()
    {
        return response()->json([
            'status' => 'ok',
            'timestamp' => now()->toISOString()
        ], 200);
    }

    /**
     * Check the health of all services
     */
    private function checkServices(): array
    {
        $services = [];
        
        // Database health check
        try {
            DB::connection()->getPdo();
            $services['database'] = [
                'status' => 'up',
                'message' => 'Database connection successful',
                'response_time' => $this->measureResponseTime(function () {
                    DB::select('SELECT 1');
                })
            ];
        } catch (\Exception $e) {
            $services['database'] = [
                'status' => 'down',
                'message' => 'Database connection failed: ' . $e->getMessage(),
                'response_time' => null
            ];
        }
        
        // Redis health check - with fallback for development
        try {
            if (extension_loaded('redis')) {
                $redis = Redis::connection();
                $redis->ping();
                $services['redis'] = [
                    'status' => 'up',
                    'message' => 'Redis connection successful',
                    'response_time' => $this->measureResponseTime(function () use ($redis) {
                        $redis->ping();
                    })
                ];
            } else {
                $services['redis'] = [
                    'status' => 'warning',
                    'message' => 'Redis extension not available (development environment)',
                    'response_time' => null
                ];
            }
        } catch (\Exception $e) {
            $services['redis'] = [
                'status' => 'down',
                'message' => 'Redis connection failed: ' . $e->getMessage(),
                'response_time' => null
            ];
        }
        
        // Cache health check - with fallback for development
        try {
            if (config('cache.default') === 'redis' && !extension_loaded('redis')) {
                $services['cache'] = [
                    'status' => 'warning',
                    'message' => 'Cache configured for Redis but extension not available',
                    'response_time' => null
                ];
            } else {
                Cache::put('health_check', 'ok', 1);
                $cacheValue = Cache::get('health_check');
                $services['cache'] = [
                    'status' => 'up',
                    'message' => 'Cache system working',
                    'response_time' => $this->measureResponseTime(function () {
                        Cache::put('health_check', 'ok', 1);
                        Cache::get('health_check');
                    })
                ];
            }
        } catch (\Exception $e) {
            $services['cache'] = [
                'status' => 'down',
                'message' => 'Cache system failed: ' . $e->getMessage(),
                'response_time' => null
            ];
        }
        
        // Storage health check
        try {
            $storagePath = storage_path();
            if (is_writable($storagePath)) {
                $services['storage'] = [
                    'status' => 'up',
                    'message' => 'Storage directory is writable',
                    'response_time' => null
                ];
            } else {
                $services['storage'] = [
                    'status' => 'down',
                    'message' => 'Storage directory is not writable',
                    'response_time' => null
                ];
            }
        } catch (\Exception $e) {
            $services['storage'] = [
                'status' => 'down',
                'message' => 'Storage check failed: ' . $e->getMessage(),
                'response_time' => null
            ];
        }
        
        return $services;
    }

    /**
     * Get system uptime
     */
    private function getUptime(): string
    {
        if (function_exists('sys_getloadavg')) {
            $load = sys_getloadavg();
            return "Load: " . implode(', ', array_map(function($load) {
                return number_format($load, 2);
            }, $load));
        }

        return "Uptime information not available";
    }

    /**
     * Get memory usage
     */
    private function getMemoryUsage(): array
    {
        $memoryLimit = ini_get('memory_limit');
        $memoryUsage = memory_get_usage(true);
        $memoryPeak = memory_get_peak_usage(true);

        return [
            'limit' => $memoryLimit,
            'current' => $this->formatBytes($memoryUsage),
            'peak' => $this->formatBytes($memoryPeak),
            'percentage' => $this->getMemoryPercentage($memoryLimit, $memoryUsage)
        ];
    }

    /**
     * Format bytes to human readable format
     */
    private function formatBytes($bytes, $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];

        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }

        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * Calculate memory usage percentage
     */
    private function getMemoryPercentage($limit, $usage): float
    {
        $limitBytes = $this->parseMemoryLimit($limit);
        if ($limitBytes === -1) return 0; // Unlimited

        return round(($usage / $limitBytes) * 100, 2);
    }

    /**
     * Parse memory limit string to bytes
     */
    private function parseMemoryLimit($limit): int
    {
        if ($limit === '-1') return -1; // Unlimited

        $unit = strtolower(substr($limit, -1));
        $value = (int) substr($limit, 0, -1);

        switch ($unit) {
            case 'k': return $value * 1024;
            case 'm': return $value * 1024 * 1024;
            case 'g': return $value * 1024 * 1024 * 1024;
            default: return $value;
        }
    }

    /**
     * Measure response time of a function
     */
    private function measureResponseTime(callable $function): float
    {
        $start = microtime(true);
        $function();
        $end = microtime(true);

        return round(($end - $start) * 1000, 2); // Return in milliseconds
    }
}
