<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class CorrelationId
{
    public const HEADER = 'X-Correlation-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $cid = $request->header(self::HEADER) ?: (string) Str::uuid();
        $request->headers->set(self::HEADER, $cid);
        app()->instance('correlation_id', $cid);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set(self::HEADER, $cid);
        return $response;
    }
}
