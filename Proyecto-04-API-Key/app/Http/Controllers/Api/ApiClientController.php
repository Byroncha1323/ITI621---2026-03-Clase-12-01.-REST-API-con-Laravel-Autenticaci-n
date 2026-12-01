<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Controlador para consultar la identidad de aplicaciones y desactivar claves.
 */
class ApiClientController extends Controller
{
    /**
     * GET /api/me — Devuelve la identidad de la aplicación autenticada (sin exponer la clave).
     */
    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->attributes->get('api_client'),
        ], 200);
    }

    /**
     * POST /api/logout — Desactiva la API Key actual para que deje de funcionar inmediatamente.
     */
    public function deactivateCurrent(Request $request): JsonResponse
    {
        /** @var ApiClient $client */
        $client = $request->attributes->get('api_client');
        $client->update(['estado' => 'inactiva']);

        return response()->json([
            'message' => 'API Key desactivada correctamente.',
            'client' => $client,
        ], 200);
    }
}
