<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Keeps every host but the live domain (staging, local) out of search engines.
 */
class NoIndexOutsideProduction
{
    private const PRODUCTION_HOSTS = ['kornhaus-roetelstrasse.ch', 'www.kornhaus-roetelstrasse.ch'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! in_array($request->getHost(), self::PRODUCTION_HOSTS, true)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}
