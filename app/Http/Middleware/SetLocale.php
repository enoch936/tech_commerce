<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetLocale
{
    public function handle(Request $request, Closure $next): mixed
    {
        $locale = $request->session()->get('locale', 'en');
        if (! in_array($locale, ['en', 'am'], true)) {
            $locale = 'en';
        }
        app()->setLocale($locale);

        return $next($request);
    }
}
