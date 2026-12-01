<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/**
 * Controlador de Autenticación mediante Tokens Personales con Laravel Sanctum (Proyecto 1).
 */
class AuthController extends Controller
{
    /**
     * POST /api/login — Verifica credenciales y emite un Personal Access Token.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            return response()->json([
                'message' => 'Credenciales inválidas.',
            ], 401);
        }

        $tokenName = $credentials['device_name'] ?? 'api-academica-sanctum';
        $token = $user->createToken($tokenName)->plainTextToken;

        return response()->json([
            'message' => 'Autenticación exitosa.',
            'token_type' => 'Bearer',
            'token' => $token,
            'user' => $user,
        ], 200);
    }

    /**
     * GET /api/me — Devuelve la identidad del usuario autenticado mediante el token actual.
     */
    public function me(Request $request)
    {
        return response()->json([
            'data' => $request->user(),
        ], 200);
    }

    /**
     * POST /api/logout — Revoca únicamente el token actual sin invalidar otros dispositivos del mismo usuario.
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Sesión cerrada y token actual revocado correctamente.',
        ], 200);
    }
}
