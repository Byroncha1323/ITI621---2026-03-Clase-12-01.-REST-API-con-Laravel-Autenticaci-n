<?php

namespace Database\Seeders;

use App\Models\Estudiante;
use App\Models\Materia;
use App\Models\Matricula;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeder común de datos ficticios de prueba (Apartados 3 y 10 del Taller).
 * Utiliza el sistema de hashing de Laravel para nunca guardar contraseñas en texto plano.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // La contraseña de laboratorio se lee de variable de entorno (con valor ficticio local por defecto)
        $demoPassword = env('DEMO_USER_PASSWORD');
        if (! is_string($demoPassword) || strlen($demoPassword) < 12) {
            throw new \RuntimeException('Configure DEMO_USER_PASSWORD con al menos 12 caracteres antes de ejecutar el seeder.');
        }

        User::updateOrCreate(
            ['email' => 'ana.morales@institucion.edu.cr'],
            [
                'name' => 'Ana Morales (Usuario Académico)',
                'password' => Hash::make($demoPassword),
            ]
        );

        User::updateOrCreate(
            ['email' => 'registro@institucion.edu.cr'],
            [
                'name' => 'Oficina de Registro',
                'password' => Hash::make($demoPassword),
            ]
        );

        $estudiantesData = [
            [
                'nombre' => 'Valeria',
                'apellidos' => 'Solís Méndez',
                'correo' => 'valeria.solis@est.edu.cr',
                'identificacion' => '2-0811-0452',
                'fecha_nacimiento' => '2004-03-14',
            ],
            [
                'nombre' => 'Mateo',
                'apellidos' => 'Vargas Quirós',
                'correo' => 'mateo.vargas@est.edu.cr',
                'identificacion' => '1-1902-0774',
                'fecha_nacimiento' => '2003-11-22',
            ],
            [
                'nombre' => 'Sofía',
                'apellidos' => 'Rojas Araya',
                'correo' => 'sofia.rojas@est.edu.cr',
                'identificacion' => '4-0256-0918',
                'fecha_nacimiento' => '2005-06-08',
            ],
        ];

        $estudiantes = [];
        foreach ($estudiantesData as $est) {
            $estudiantes[] = Estudiante::updateOrCreate(
                ['identificacion' => $est['identificacion']],
                $est
            );
        }

        $materiasData = [
            ['codigo' => 'ITI-621', 'nombre' => 'Tecnologías y Sistemas Web III', 'creditos' => 3],
            ['codigo' => 'ITI-523', 'nombre' => 'Tecnologías y Sistemas Web II', 'creditos' => 4],
            ['codigo' => 'ITI-612', 'nombre' => 'Seguridad en Servicios Web', 'creditos' => 3],
        ];

        $materias = [];
        foreach ($materiasData as $mat) {
            $materias[] = Materia::updateOrCreate(['codigo' => $mat['codigo']], $mat);
        }

        Matricula::updateOrCreate(
            ['estudiante_id' => $estudiantes[0]->id, 'materia_id' => $materias[0]->id, 'periodo' => '2026-III'],
            ['fecha_matricula' => '2026-09-05']
        );

        Matricula::updateOrCreate(
            ['estudiante_id' => $estudiantes[1]->id, 'materia_id' => $materias[0]->id, 'periodo' => '2026-III'],
            ['fecha_matricula' => '2026-09-06']
        );

        Matricula::updateOrCreate(
            ['estudiante_id' => $estudiantes[2]->id, 'materia_id' => $materias[2]->id, 'periodo' => '2026-III'],
            ['fecha_matricula' => '2026-09-07']
        );

    }
}
