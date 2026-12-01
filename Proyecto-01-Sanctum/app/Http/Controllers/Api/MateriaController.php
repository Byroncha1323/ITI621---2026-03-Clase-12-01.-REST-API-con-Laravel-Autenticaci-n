<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Materia;

/**
 * Controlador académico común para Materias (Apartado 4 del Taller).
 */
class MateriaController extends Controller
{
    /**
     * Listar el catálogo de materias disponibles (200 OK).
     */
    public function index()
    {
        return response()->json([
            'data' => Materia::orderBy('id')->get(),
        ], 200);
    }
}
