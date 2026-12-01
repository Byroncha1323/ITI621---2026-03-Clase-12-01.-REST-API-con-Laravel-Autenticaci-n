<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;
use Laravel\Passport\Http\Middleware\EnsureClientIsResourceOwner;

/*
|--------------------------------------------------------------------------
| Proyecto 3: Rutas API protegidas con Laravel Passport (OAuth 2.0 + Scopes)
| El token se obtiene en POST /oauth/token (Client Credentials Grant).
|--------------------------------------------------------------------------
*/

Route::middleware(EnsureClientIsResourceOwner::class)->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/estudiantes', [EstudianteController::class, 'index'])
        ->middleware(EnsureClientIsResourceOwner::using('estudiantes:read'));

    Route::get('/estudiantes/{id}', [EstudianteController::class, 'show'])
        ->middleware(EnsureClientIsResourceOwner::using('estudiantes:read'));

    Route::post('/estudiantes', [EstudianteController::class, 'store'])
        ->middleware(EnsureClientIsResourceOwner::using('estudiantes:create'));

    Route::get('/materias', [MateriaController::class, 'index'])
        ->middleware(EnsureClientIsResourceOwner::using('materias:read'));

    Route::get('/matriculas', [MatriculaController::class, 'index'])
        ->middleware(EnsureClientIsResourceOwner::using('matriculas:read'));
});