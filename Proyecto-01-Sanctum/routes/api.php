<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Proyecto 1: Rutas API con Laravel Sanctum (Apartados 4 y 5 del Taller)
|--------------------------------------------------------------------------
*/

// Ruta pública para obtener credencial de acceso
Route::post('/login', [AuthController::class, 'login']);

// Rutas protegidas mediante el middleware auth:sanctum
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    Route::get('/estudiantes', [EstudianteController::class, 'index']);
    Route::get('/estudiantes/{id}', [EstudianteController::class, 'show']);
    Route::post('/estudiantes', [EstudianteController::class, 'store']);

    Route::get('/materias', [MateriaController::class, 'index']);
    Route::get('/matriculas', [MatriculaController::class, 'index']);
});
