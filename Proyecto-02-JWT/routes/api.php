<?php

use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\MateriaController;
use App\Http\Controllers\Api\MatriculaController;
use Illuminate\Support\Facades\Route;

// Plantilla base de rutas académicas (Pendiente proteger con JWT en commit de Darlyn Cambronero)
Route::get('/estudiantes', [EstudianteController::class, 'index']);
Route::get('/estudiantes/{id}', [EstudianteController::class, 'show']);
Route::post('/estudiantes', [EstudianteController::class, 'store']);
Route::get('/materias', [MateriaController::class, 'index']);
Route::get('/matriculas', [MatriculaController::class, 'index']);
