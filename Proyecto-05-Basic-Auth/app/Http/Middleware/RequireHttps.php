<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use JsonException;
use Symfony\Component\HttpFoundation\Response;

class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/*', 'oauth/*')) {
            return $next($request);
        }

        if (! $request->isSecure()) {
            return response()->json(['message' => 'Se requiere HTTPS.'], 403);
        }

        if ($request->isJson() && $request->getContent() !== '') {
            try {
                json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException) {
                return response()->json(['message' => 'JSON mal formado.'], 400);
            }
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
