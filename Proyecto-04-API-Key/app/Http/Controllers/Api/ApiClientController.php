<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Controlador para registrar aplicaciones consumidoras, consultar /me y desactivar claves.
 */
class ApiClientController extends Controller
{
    /**
     * POST /api/login (equivalente administrativo): Registra consumidor y muestra la clave UNA sola vez.
     */
    public function issueKey(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:120',
        ]);

        $plainKey = 'ak_' . Str::random(40);

        $client = ApiClient::create([
            'nombre' => $validated['nombre'],
            'key_prefix' => substr($plainKey, 0, 10) . '...',
            'key_hash' => hash('sha256', $plainKey),
            'estado' => 'activa',
        ]);

        return response()->json([
            'message' => 'Aplicación registrada. Guarde la API Key; no se volverá a mostrar completa.',
            'client' => $client,
            'api_key' => $plainKey,
        ], 201);
    }

    /**
     * GET /api/me — Devuelve la identidad de la aplicación autenticada (sin exponer la clave).
     */
    public function me(Request $request)
    {
        return response()->json([
            'data' => $request->attributes->get('api_client'),
        ], 200);
    }

    /**
     * POST /api/logout — Desactiva la API Key actual para que deje de funcionar inmediatamente.
     */
    public function deactivateCurrent(Request $request)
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
