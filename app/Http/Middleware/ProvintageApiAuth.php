<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ProvintageApiAuth
{
    /**
     * Авторизация запросов от Провинтажа по API ключу.
     * Принимает ключ через: заголовок X-Api-Key, query-параметр api_key, или Bearer token.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expectedKey = config('provintage.api_key');

        $providedKey = $request->header('X-Api-Key')
            ?? $request->query('api_key')
            ?? $request->bearerToken();

        if (!$providedKey || $providedKey !== $expectedKey) {
            return response()->json([
                'error' => 'Unauthorized',
                'message' => 'Неверный или отсутствующий API ключ',
            ], 401);
        }

        return $next($request);
    }
}
