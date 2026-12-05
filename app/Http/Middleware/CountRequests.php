<?php

namespace App\Http\Middleware;

use App\Support\RequestMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CountRequests
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Scrape Prometheus dan healthcheck Docker bukan trafik pengguna, jadi tidak dihitung.
        if (! $request->is('api/metrics', 'up')) {
            RequestMetrics::record($request->method(), $response->getStatusCode());
        }

        return $response;
    }
}
