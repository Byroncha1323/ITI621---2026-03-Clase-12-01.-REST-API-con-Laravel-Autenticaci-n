<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Matricula;

/**
 * Controlador académico común para Matrículas (Apartado 4 del Taller).
 */
class MatriculaController extends Controller
{
    /**
     * Listar todas las matrículas con su estudiante y materia asociada (200 OK).
     */
    public function index()
    {
        return response()->json([
            'data' => Matricula::with(['estudiante', 'materia'])->orderBy('id')->get(),
        ], 200);
    }
}
