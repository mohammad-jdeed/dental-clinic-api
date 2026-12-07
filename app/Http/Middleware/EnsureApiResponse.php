<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureApiResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($response->headers->get('Content-Type') === 'application/json'
            || str_contains((string) $response->headers->get('Content-Type'), 'application/json')) {
            return $response;
        }

        return response()->json([
            'success' => false,
            'message' => 'The requested API response could not be generated.',
            'data' => null,
            'errors' => null,
        ], $response->getStatusCode());
    }
}
