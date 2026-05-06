<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetImageContext
{
    public function handle(Request $request, Closure $next): mixed
    {
        app()->instance('image_context', 'admin');
        app()->setLocale('ru');
        return $next($request);
    }
}
