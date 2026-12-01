<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

/**
 * Configuración del servidor OAuth 2.0 y definición de Scopes (Proyecto 3).
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Passport::tokensExpireIn(now()->addMinutes(60));

        Passport::tokensCan([
            'estudiantes:read' => 'Consultar listado y detalle de estudiantes',
            'estudiantes:create' => 'Registrar nuevos estudiantes',
            'materias:read' => 'Consultar catálogo de materias',
            'matriculas:read' => 'Consultar listado de matrículas',
        ]);
    }
}
