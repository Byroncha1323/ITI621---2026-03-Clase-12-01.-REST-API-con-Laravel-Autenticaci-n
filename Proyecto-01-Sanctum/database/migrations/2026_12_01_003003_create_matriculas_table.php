<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Migración común de la tabla 'matriculas' (Apartado 3 del Taller).
 * Campos requeridos: id, estudiante_id (FK), materia_id (FK), periodo, fecha_matricula, timestamps.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('matriculas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('estudiante_id')->constrained('estudiantes')->cascadeOnDelete();
            $table->foreignId('materia_id')->constrained('materias')->cascadeOnDelete();
            $table->string('periodo', 20);
            $table->date('fecha_matricula');
            $table->timestamps();

            $table->unique(['estudiante_id', 'materia_id', 'periodo']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('matriculas');
    }
};
