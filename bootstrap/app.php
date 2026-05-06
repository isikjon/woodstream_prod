<?php

// Глобальный полифилл для mb_split и mb_str_split (если расширение mbstring не установлено)
if (!function_exists('mb_split')) {
    function mb_split($pattern, $string, $limit = -1) {
        return preg_split('/' . $pattern . '/u', $string, $limit);
    }
}
if (!function_exists('mb_str_split')) {
    function mb_str_split($string, $length = 1) {
        return preg_split('/(?<!^)(?!$)/u', $string);
    }
}

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'mobile.auth' => \App\Http\Middleware\MobileAuth::class,
            'manager.auth' => \App\Http\Middleware\ManagerAuth::class,
        ]);
        $middleware->appendToGroup('web', [
            \App\Http\Middleware\RedirectOldUrls::class,
            \App\Http\Middleware\ShareCategories::class,
            \App\Http\Middleware\NormalizeFileUploadData::class,
        ]);
        
        $middleware->validateCsrfTokens(except: [
            'api/telegram/webhook',
            'api/telegram/post-webhook',
            'api/telegram/import-post',
            'api/provintage/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Not Found'], 404);
            }
            
            return response()->view('errors.404', [], 404);
        });
    })->create();
