<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function me(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()]);
    }

    public function logout(): JsonResponse
    {
        return response()->json(['message' => 'HTTP Basic no mantiene sesión. Deje de enviar las credenciales; para invalidarlas, cambie la contraseña.']);
    }
}
