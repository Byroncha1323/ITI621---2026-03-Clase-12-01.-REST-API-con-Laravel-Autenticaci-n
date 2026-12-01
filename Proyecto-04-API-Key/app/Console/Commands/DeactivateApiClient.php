<?php

namespace App\Console\Commands;

use App\Models\ApiClient;
use Illuminate\Console\Command;

class DeactivateApiClient extends Command
{
    protected $signature = 'api-client:deactivate {id : ID de la aplicación}';

    protected $description = 'Desactiva administrativamente una API Key.';

    public function handle(): int
    {
        $client = ApiClient::find($this->argument('id'));
        if (! $client) {
            $this->error('Consumidor inexistente.');

            return self::FAILURE;
        }
        $client->update(['estado' => 'inactiva']);
        $this->info('API Key desactivada.');

        return self::SUCCESS;
    }
}
