<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Modelo Eloquent Estudiante (Escenario común del taller).
 */
class Estudiante extends Model
{
    use HasFactory;

    protected $table = 'estudiantes';

    protected $fillable = [
        'nombre',
        'apellidos',
        'correo',
        'identificacion',
        'fecha_nacimiento',
    ];

    /**
     * Un estudiante puede tener muchas matrículas (1:N).
     */
    public function matriculas(): HasMany
    {
        return $this->hasMany(Matricula::class);
    }

    /**
     * Materias matriculadas por el estudiante (N:N).
     */
    public function materias(): BelongsToMany
    {
        return $this->belongsToMany(Materia::class, 'matriculas')
            ->withPivot('periodo', 'fecha_matricula')
            ->withTimestamps();
    }
}
