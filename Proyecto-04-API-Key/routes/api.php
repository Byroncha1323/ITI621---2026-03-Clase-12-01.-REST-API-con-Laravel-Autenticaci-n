<?php

use App\Http\Controllers\Api\ApiClientController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use App\Http\Middleware\ValidateApiKey;
use Illuminate\Support\Facades\Route;

// Rutas públicas (no requieren API Key)
Route::get('/status', fn () => response()->json(['status' => 'online', 'auth' => 'X-API-Key']));
// La emisión de claves se realiza por consola: php artisan api-client:create "Nombre".

// Rutas protegidas mediante el middleware propio ValidateApiKey (encabezado X-API-Key)
Route::middleware(ValidateApiKey::class)->group(function () {
    Route::get('/me', [ApiClientController::class, 'me']);
    Route::post('/logout', [ApiClientController::class, 'deactivateCurrent']);
    Route::get('/materias', [MateriaController::class, 'index']);
    Route::get('/estudiantes', [EstudianteController::class, 'index']);
    Route::get('/estudiantes/{id}', [EstudianteController::class, 'show']);
    Route::post('/estudiantes', [EstudianteController::class, 'store']);
    Route::get('/matriculas', [MatriculaController::class, 'index']);
});
