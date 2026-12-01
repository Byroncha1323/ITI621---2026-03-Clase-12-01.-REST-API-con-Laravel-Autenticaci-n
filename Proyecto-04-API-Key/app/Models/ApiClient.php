<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Modelo de aplicación consumidora autorizada por API Key (almacenada como hash SHA-256).
 */
class ApiClient extends Model
{
    protected $table = 'api_clients';

    protected $fillable = [
        'nombre',
        'key_prefix',
        'key_hash',
        'estado',
        'solicitudes_totales',
        'ultimo_uso_at',
    ];

    protected $hidden = [
        'key_hash',
    ];

    protected function casts(): array
    {
        return [
            'ultimo_uso_at' => 'datetime',
        ];
    }
}
