<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserLocale;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetUserLocale
{
    /**
     * Set the application locale based on the authenticated user's preference.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale?->value ?? $request->session()->get('locale');

        if (is_string($locale) && in_array($locale, array_column(UserLocale::cases(), 'value'), true)) {
            App::setLocale($locale);
        }

        return $next($request);
    }
}
