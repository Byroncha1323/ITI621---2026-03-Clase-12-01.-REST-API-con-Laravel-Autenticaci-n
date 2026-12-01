<?php

namespace Tests\Feature;

use App\Models\ApiClient;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AcademicApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

    }

    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null): TestResponse
    {
        $this->app['auth']->forgetGuards();

        if (str_starts_with($uri, '/')) {
            $uri = 'https://localhost'.$uri;
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }

    private function credentials(): array
    {
        $user = User::factory()->create(['password' => Hash::make('SoloPruebas2026!')]);

        return ['email' => $user->email, 'password' => 'SoloPruebas2026!'];
    }

    private function headers(): array
    {
        $key = 'ak_'.bin2hex(random_bytes(32));
        ApiClient::create(['nombre' => 'Biblioteca', 'key_prefix' => substr($key, 0, 10), 'key_hash' => hash('sha256', $key), 'estado' => 'activa']);

        return ['X-API-Key' => $key];
    }

    public static function protectedRoutes(): array
    {
        return [
            'identidad' => ['GET', '/api/me'],
            'lista estudiantes' => ['GET', '/api/estudiantes'],
            'detalle estudiante' => ['GET', '/api/estudiantes/1'],
            'crear estudiante' => ['POST', '/api/estudiantes'],
            'materias' => ['GET', '/api/materias'],
            'matriculas' => ['GET', '/api/matriculas'],
            'logout' => ['POST', '/api/logout'],
        ];
    }

    #[DataProvider('protectedRoutes')]
    public function test_missing_credentials_return_401(string $method, string $uri): void
    {
        $this->json($method, $uri)->assertUnauthorized()->assertJsonMissingPath('data');
    }

    #[DataProvider('protectedRoutes')]
    public function test_invalid_credentials_return_401(string $method, string $uri): void
    {
        $this->json($method, $uri, [], ['X-API-Key' => 'incorrecta'])->assertUnauthorized()->assertJsonMissingPath('data');
    }

    public function test_authenticated_consumer_reads_academic_relationships(): void
    {
        $this->seed();
        $headers = $this->headers();

        $this->getJson('/api/estudiantes', $headers)->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/estudiantes/1', $headers)->assertOk()->assertJsonPath('data.nombre', 'Valeria')->assertJsonCount(1, 'data.materias');
        $this->getJson('/api/materias', $headers)->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/matriculas', $headers)->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/estudiantes/999999', $headers)->assertNotFound();
    }

    public function test_valid_student_is_created_and_duplicate_is_rejected(): void
    {
        $headers = $this->headers();
        $data = ['nombre' => 'Lucía', 'apellidos' => 'Mora', 'correo' => 'lucia@example.test', 'identificacion' => 'LAB-123', 'fecha_nacimiento' => '2000-04-15'];

        $this->postJson('/api/estudiantes', $data, $headers)->assertCreated()->assertJsonPath('data.correo', 'lucia@example.test');
        $this->assertDatabaseHas('estudiantes', $data);
        $this->postJson('/api/estudiantes', $data, $headers)->assertUnprocessable()->assertJsonValidationErrors(['correo', 'identificacion']);
        $this->assertDatabaseCount('estudiantes', 1);
    }

    public function test_missing_student_fields_return_422_without_writing(): void
    {
        $this->postJson('/api/estudiantes', [], $this->headers())->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'apellidos', 'correo', 'identificacion', 'fecha_nacimiento']);
        $this->assertDatabaseCount('estudiantes', 0);
    }

    public function test_invalid_student_fields_return_422_without_writing(): void
    {
        $this->postJson('/api/estudiantes', [
            'nombre' => str_repeat('a', 101), 'apellidos' => str_repeat('b', 101),
            'correo' => 'sin-correo', 'identificacion' => str_repeat('x', 31), 'fecha_nacimiento' => '2999-01-01',
        ], $this->headers())->assertUnprocessable()
            ->assertJsonValidationErrors(['nombre', 'apellidos', 'correo', 'identificacion', 'fecha_nacimiento']);
        $this->assertDatabaseCount('estudiantes', 0);
    }

    public function test_http_is_rejected_before_authentication(): void
    {
        $this->withServerVariables(['HTTPS' => 'off', 'SERVER_PORT' => 80]);
        $this->getJson('http://localhost/api/me')->assertForbidden()->assertJsonPath('message', 'Se requiere HTTPS.');
    }

    public function test_malformed_json_returns_400(): void
    {
        $this->call('POST', '/api/estudiantes', [], [], [], ['CONTENT_TYPE' => 'application/json'], '{invalid')->assertBadRequest();
    }

    public function test_key_is_hashed_usage_is_recorded_and_deactivation_is_enforced(): void
    {
        $headers = $this->headers();
        $second = $this->headers();
        $this->getJson('/api/me', $headers)->assertOk()->assertJsonMissingPath('data.key_hash')->assertJsonMissingPath('data.api_key');
        $client = ApiClient::where('key_hash', hash('sha256', $headers['X-API-Key']))->firstOrFail();
        $this->assertSame(1, $client->solicitudes_totales);
        $this->assertNotNull($client->ultimo_uso_at);
        $this->assertNotSame($headers['X-API-Key'], $client->key_hash);
        $this->postJson('/api/logout', [], $headers)->assertOk();
        $this->getJson('/api/materias', $headers)->assertUnauthorized();
        $this->getJson('/api/materias', $second)->assertOk();
        $this->assertDatabaseHas('api_clients', ['id' => $client->id, 'estado' => 'inactiva']);
    }

    public function test_public_status_does_not_issue_keys(): void
    {
        $this->getJson('/api/status')->assertOk();
        $this->postJson('/api/login', ['nombre' => 'Intruso'])->assertNotFound();
        $this->assertDatabaseCount('api_clients', 0);
    }

    public function test_administrator_can_create_and_deactivate_a_client(): void
    {
        $this->artisan('api-client:create', ['nombre' => 'Biblioteca'])->assertSuccessful();
        $client = ApiClient::firstOrFail();
        $this->assertSame(64, strlen($client->key_hash));
        $this->artisan('api-client:deactivate', ['id' => $client->id])->expectsOutput('API Key desactivada.')->assertSuccessful();
        $this->assertDatabaseHas('api_clients', ['id' => $client->id, 'estado' => 'inactiva']);
    }

    public function test_rate_limit_is_per_consumer(): void
    {
        $headers = $this->headers();
        $other = $this->headers();
        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/me', $headers)->assertOk();
        }
        $this->getJson('/api/me', $headers)->assertTooManyRequests();
        $this->getJson('/api/me', $other)->assertOk();
    }
}
