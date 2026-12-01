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

        return ['Authorization' => 'Basic '.base64_encode($credentials['email'].':'.$credentials['password'])];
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
        $this->json($method, $uri, [], ['Authorization' => 'Basic '.base64_encode('nadie@example.test:incorrecta')])->assertUnauthorized()->assertJsonMissingPath('data');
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

    public static function malformedBasic(): array
    {
        return [
            'base64 inválido' => ['Basic !!!'],
            'sin separador' => ['Basic '.base64_encode('sin-dos-puntos')],
            'esquema incorrecto' => ['Bearer abc'],
            'vacío' => ['Basic '],
            'usuario vacío' => ['Basic '.base64_encode(':clave')],
        ];
    }

    #[DataProvider('malformedBasic')]
    public function test_malformed_basic_returns_401_and_challenge(string $header): void
    {
        $this->getJson('/api/me', ['Authorization' => $header])->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Basic realm="API Academica", charset="UTF-8"');
    }

    public function test_password_hash_and_stateless_logout(): void
    {
        $credentials = $this->credentials();
        $headers = ['Authorization' => 'Basic '.base64_encode($credentials['email'].':'.$credentials['password'])];
        $this->assertTrue(Hash::check($credentials['password'], User::where('email', $credentials['email'])->firstOrFail()->password));
        $this->getJson('/api/me', $headers)->assertOk()->assertJsonPath('data.email', $credentials['email'])->assertJsonMissingPath('data.password');
        $this->postJson('/api/logout', [], $headers)->assertOk();
        $this->getJson('/api/me', $headers)->assertOk();
        $this->getJson('/api/me')->assertUnauthorized();
        User::where('email', $credentials['email'])->update(['password' => Hash::make('PasswordCambiada2026!')]);
        $this->getJson('/api/me', $headers)->assertUnauthorized();
    }
}
