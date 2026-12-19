<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->cookie('locale', config('app.locale', 'en'));
        $availableLocales = ['en', 'fa', 'ps'];

        App::setLocale(
            is_string($locale) && in_array($locale, $availableLocales, true)
                ? $locale
                : 'en',
        );

        return $next($request);
    }
}
