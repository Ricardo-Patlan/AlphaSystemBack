<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class EnsureRecoClientId
{
    public function handle(Request $request, Closure $next)
    {
        $cookieName = 'reco_id';

        if (Auth::check()) {
            $request->attributes->set('reco_id', null);
            return $next($request);
        }

        $id = $request->cookie($cookieName);
        if (! $id) {
            $id = (string) Str::uuid();
        }
        $request->attributes->set('reco_id', $id);

        $response = $next($request);

        if (! $request->cookie($cookieName)) {
            $response->headers->setCookie(
                cookie(
                    $cookieName,
                    $id,
                    60 * 24 * 365,
                    '/',
                    null,
                    false,
                    true,
                    false,
                    'Lax'
                )
            );
        }

        return $response;
    }
}
