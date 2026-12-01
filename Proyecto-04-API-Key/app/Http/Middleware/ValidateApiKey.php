<?php

namespace App\Http\Middleware;

use App\Models\ApiClient;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware propio para validar la clave de aplicación en el encabezado X-API-Key.
 */
class ValidateApiKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainKey = $request->header('X-API-Key');

        if (! $plainKey) {
            return response()->json([
                'message' => 'Encabezado X-API-Key ausente.',
            ], 401);
        }

        $incomingHash = hash('sha256', $plainKey);
        $client = ApiClient::where('key_hash', $incomingHash)->first();

        if (! $client || ! hash_equals($client->key_hash, $incomingHash)) {
            return response()->json([
                'message' => 'API Key inválida.',
            ], 401);
        }

        if ($client->estado !== 'activa') {
            return response()->json([
                'message' => 'La API Key de esta aplicación se encuentra inactiva.',
            ], 403);
        }

        // Rate limiting por consumidor (60 peticiones por minuto)
        $rateKey = 'api_client:' . $client->id;
        if (RateLimiter::tooManyAttempts($rateKey, 60)) {
            return response()->json([
                'message' => 'Límite de solicitudes excedido para este consumidor.',
            ], 429);
        }
        RateLimiter::hit($rateKey, 60);

        // Registrar uso básico sin almacenar nunca la API Key completa en los logs
        $client->increment('solicitudes_totales', 1, ['ultimo_uso_at' => now()]);
        Log::info('Consumo API Key autorizado', [
            'client_id' => $client->id,
            'cliente' => $client->nombre,
            'ruta' => $request->path(),
            'metodo' => $request->method(),
        ]);

        $request->attributes->set('api_client', $client);

        return $next($request);
    }
}
