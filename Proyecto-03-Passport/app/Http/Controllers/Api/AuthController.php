<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Passport\Client;
use Laravel\Passport\Token;
use League\OAuth2\Server\ResourceServer;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Bridge\PsrHttpMessage\Factory\PsrHttpFactory;

class AuthController extends Controller
{
    private function validatedRequest(Request $request, ResourceServer $server): ServerRequestInterface
    {
        return $server->validateAuthenticatedRequest((new PsrHttpFactory)->createRequest($request));
    }

    public function me(Request $request, ResourceServer $server): JsonResponse
    {
        $validated = $this->validatedRequest($request, $server);
        $client = Client::findOrFail($validated->getAttribute('oauth_client_id'));

        return response()->json([
            'tipo_consumidor' => 'oauth2_client',
            'client_id' => $client->id,
            'nombre_cliente' => $client->name,
            'scopes' => $validated->getAttribute('oauth_scopes'),
        ]);
    }

    public function logout(Request $request, ResourceServer $server): JsonResponse
    {
        $validated = $this->validatedRequest($request, $server);
        Token::findOrFail($validated->getAttribute('oauth_access_token_id'))->revoke();

        return response()->json(['message' => 'Access Token OAuth 2.0 revocado correctamente.']);
    }
}
