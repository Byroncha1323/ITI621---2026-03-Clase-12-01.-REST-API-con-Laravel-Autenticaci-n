<?php

namespace Tests\Feature;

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
        app('tymon.jwt')->unsetToken();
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
        $credentials = $this->credentials();
        $token = $this->postJson('/api/login', $credentials)->assertOk()->json('access_token');

        return ['Authorization' => 'Bearer '.$token];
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
        $this->json($method, $uri, [], ['Authorization' => 'Bearer incorrecto'])->assertUnauthorized()->assertJsonMissingPath('data');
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

    public function test_invalid_password_returns_401_and_missing_credentials_return_422(): void
    {
        $credentials = $this->credentials();
        $this->postJson('/api/login', [...$credentials, 'password' => 'incorrecta'])->assertUnauthorized();
        $this->postJson('/api/login', [])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_jwt_claims_and_revocation_and_refresh(): void
    {
        $credentials = $this->credentials();
        $token = $this->postJson('/api/login', $credentials)->assertOk()->assertJsonPath('expires_in', 3600)->json('access_token');
        $payload = json_decode(base64_decode(explode('.', $token)[1]), true);
        $this->assertArrayHasKey('sub', $payload);
        $this->assertArrayHasKey('iat', $payload);
        $this->assertArrayHasKey('exp', $payload);
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/me', $headers)->assertOk()->assertJsonMissingPath('data.password');
        $new = $this->postJson('/api/refresh', [], $headers)->assertOk()->json('access_token');
        $this->getJson('/api/me', $headers)->assertUnauthorized();
        $headers = ['Authorization' => 'Bearer '.$new];
        $this->postJson('/api/logout', [], $headers)->assertOk();
        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }

    public function test_expired_signed_jwt_returns_401(): void
    {
        $this->freezeTime();
        $headers = $this->headers();
        $this->travel(61)->minutes();
        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }

    public function test_tampered_signature_and_url_token_return_401(): void
    {
        $headers = $this->headers();
        $token = substr($headers['Authorization'], 7);
        [$head, $body, $signature] = explode('.', $token);
        $signature[0] = $signature[0] === 'a' ? 'b' : 'a';
        $this->getJson('/api/me', ['Authorization' => 'Bearer '.$head.'.'.$body.'.'.$signature])->assertUnauthorized();
        $this->getJson('/api/me?token='.$token)->assertUnauthorized();
    }
}
