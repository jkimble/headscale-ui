<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureHomepageToken
{
    /**
     * Require the configured bearer token. With no token configured the
     * endpoint doesn't exist, so an unset value can never match an empty header.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = config('headscale.homepage_api_token');

        abort_unless(is_string($token) && $token !== '', 404);
        abort_unless(hash_equals($token, (string) $request->bearerToken()), 401);

        return $next($request);
    }
}
