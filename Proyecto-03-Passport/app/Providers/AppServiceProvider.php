<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Proveedor principal de servicios (Plantilla Base - Proyecto Passport).
 *
 * PENDIENTE EN COMMIT DE SEBASTIÁN BENAVIDES:
 * Definir los Scopes OAuth 2.0 con Passport::tokensCan([...]) según la Diapositiva 21.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        //
    }
}
