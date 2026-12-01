<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Passport\Client;
use Laravel\Passport\Token;

/**
 * Controlador de identidad y revocación OAuth 2.0 (Client Credentials Grant).
 */
class AuthController extends Controller
{
    /**
     * GET /api/me — Devuelve la identidad del cliente OAuth autenticado y sus scopes.
     */
    public function me(Request $request)
    {
        $bearer = $request->bearerToken();
        $jwtParts = $bearer ? explode('.', $bearer) : [];
        $claims = count($jwtParts) === 3
            ? json_decode(base64_decode(strtr($jwtParts[1], '-_', '+/')), true)
            : [];

        $clientId = $claims['aud'][0] ?? $claims['aud'] ?? $claims['sub'] ?? null;
        $client = $clientId ? Client::find($clientId) : null;

        return response()->json([
            'tipo_consumidor' => 'oauth2_client',
            'client_id' => $client?->id ?? $clientId,
            'nombre_cliente' => $client?->name ?? 'Cliente OAuth 2.0',
            'scopes' => $claims['scopes'] ?? [],
            'token_jti' => $claims['jti'] ?? null,
        ], 200);
    }

    /**
     * POST /api/logout — Revoca en base de datos el Access Token OAuth 2.0 utilizado.
     */
    public function logout(Request $request)
    {
        $bearer = $request->bearerToken();
        $jwtParts = $bearer ? explode('.', $bearer) : [];
        $claims = count($jwtParts) === 3
            ? json_decode(base64_decode(strtr($jwtParts[1], '-_', '+/')), true)
            : [];

        if (! empty($claims['jti'])) {
            Token::where('id', $claims['jti'])->update(['revoked' => true]);
        }

        return response()->json([
            'message' => 'Access Token OAuth 2.0 revocado correctamente.',
        ], 200);
    }
}