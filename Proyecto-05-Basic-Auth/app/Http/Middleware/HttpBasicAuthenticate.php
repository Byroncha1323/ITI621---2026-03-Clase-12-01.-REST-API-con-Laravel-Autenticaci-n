<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

class HttpBasicAuthenticate
{
    public function handle(Request $request, Closure $next): Response
    {
        $authorization = $request->header('Authorization', '');
        $credentials = null;
        if (preg_match('/^Basic ([A-Za-z0-9+\/=]+)$/iD', $authorization, $matches)) {
            $credentials = base64_decode($matches[1], true);
        }

        if (! is_string($credentials) || ! str_contains($credentials, ':')) {
            return $this->unauthorized();
        }

        [$email, $password] = explode(':', $credentials, 2);
        $user = User::where('email', $email)->first();
        if (! $user || ! Hash::check($password, $user->password)) {
            return $this->unauthorized();
        }

        $request->setUserResolver(fn () => $user);

        return $next($request);
    }

    private function unauthorized(): Response
    {
        return response()->json(['message' => 'Credenciales HTTP Basic ausentes o inválidas.'], 401,
            ['WWW-Authenticate' => 'Basic realm="API Academica", charset="UTF-8"']);
    }
}
