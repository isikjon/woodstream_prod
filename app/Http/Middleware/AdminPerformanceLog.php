<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class AdminPerformanceLog
{
    public function handle(Request $request, Closure $next): Response
    {
        $startTime = microtime(true);
        $startMemory = memory_get_usage(true);

        DB::enableQueryLog();

        $response = $next($request);

        $duration = round((microtime(true) - $startTime) * 1000);
        $memoryUsed = round((memory_get_usage(true) - $startMemory) / 1024 / 1024, 2);
        $queries = DB::getQueryLog();
        $queryCount = count($queries);

        $slowQueries = array_filter($queries, fn ($q) => $q['time'] > 100);
        $totalQueryTime = round(array_sum(array_column($queries, 'time')));

        DB::disableQueryLog();

        $threshold = 2000;

        if ($duration > $threshold || $queryCount > 50 || !empty($slowQueries)) {
            Log::channel('single')->warning('[ADMIN_PERF]', [
                'url' => $request->path(),
                'method' => $request->method(),
                'duration_ms' => $duration,
                'memory_mb' => $memoryUsed,
                'queries' => $queryCount,
                'query_time_ms' => $totalQueryTime,
                'slow_queries' => count($slowQueries),
                'slow_details' => array_map(fn ($q) => [
                    'sql' => mb_substr($q['query'], 0, 200),
                    'time_ms' => round($q['time']),
                ], array_slice($slowQueries, 0, 5)),
            ]);
        }

        if (config('app.debug')) {
            $response->headers->set('X-Admin-Duration-Ms', $duration);
            $response->headers->set('X-Admin-Queries', $queryCount);
            $response->headers->set('X-Admin-Query-Time-Ms', $totalQueryTime);
            $response->headers->set('X-Admin-Memory-Mb', $memoryUsed);
        }

        return $response;
    }
}
