<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class CreateApiClient extends Command
{
    protected $signature = 'api-client:create {nombre : Nombre de la aplicación}';

    protected $description = 'Registra un consumidor y muestra su API Key una sola vez (JSON).';

    public function handle(): int
    {
        $name = trim((string) $this->argument('nombre'));
        if ($name === '' || mb_strlen($name) > 120) {
            $this->error('El nombre debe tener entre 1 y 120 caracteres.');

            return self::FAILURE;
        }

        $key = 'ak_'.Str::random(64);
        $client = ApiClient::create([
            'nombre' => $name,
            'key_prefix' => substr($key, 0, 10).'...',
            'key_hash' => hash('sha256', $key),
            'estado' => 'activa',
        ]);
        $this->line(json_encode(['client_id' => $client->id, 'api_key' => $key], JSON_THROW_ON_ERROR));

        return self::SUCCESS;
    }
}
