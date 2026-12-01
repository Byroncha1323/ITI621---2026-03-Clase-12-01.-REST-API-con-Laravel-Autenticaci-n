<?php

use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;

// Plantilla base de rutas académicas (Pendiente proteger con Passport OAuth 2.0 en commit de Sebastián Benavides)
Route::get('/estudiantes', [EstudianteController::class, 'index']);
Route::get('/estudiantes/{id}', [EstudianteController::class, 'show']);
Route::post('/estudiantes', [EstudianteController::class, 'store']);
Route::get('/materias', [MateriaController::class, 'index']);
Route::get('/matriculas', [MatriculaController::class, 'index']);
