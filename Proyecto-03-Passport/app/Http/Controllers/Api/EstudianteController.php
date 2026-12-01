<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Estudiante;
use Illuminate\Http\Request;

/**
 * Controlador académico común para Estudiantes (Apartado 4 del Taller).
 * Expone GET /estudiantes, GET /estudiantes/{id} y POST /estudiantes.
 */
class EstudianteController extends Controller
{
    /**
     * Listar todos los estudiantes registrados (200 OK).
     */
    public function index()
    {
        return response()->json([
            'data' => Estudiante::orderBy('id')->get(),
        ], 200);
    }

    /**
     * Consultar un estudiante específico por su ID (200 OK o 404 Not Found).
     */
    public function show(int $id)
    {
        $estudiante = Estudiante::with('materias')->find($id);

        if (! $estudiante) {
            return response()->json([
                'message' => 'Estudiante no encontrado.',
            ], 404);
        }

        return response()->json([
            'data' => $estudiante,
        ], 200);
    }

    /**
     * Registrar un nuevo estudiante validando unicidad y formato (201 Created o 422).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => 'required|string|max:100',
            'apellidos' => 'required|string|max:100',
            'correo' => 'required|email|max:255|unique:estudiantes,correo',
            'identificacion' => 'required|string|max:30|unique:estudiantes,identificacion',
            'fecha_nacimiento' => 'required|date|before:today',
        ]);

        $estudiante = Estudiante::create($validated);

        return response()->json([
            'message' => 'Estudiante registrado correctamente.',
            'data' => $estudiante,
        ], 201);
    }
}
