<?php

namespace Tests\Feature;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AcademicApiTest extends TestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);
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
        return ['Authorization' => 'Bearer '.$this->oauthToken('estudiantes:read estudiantes:create materias:read matriculas:read')];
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

    private function oauthToken(string $scopes): string
    {
        $client = app(ClientRepository::class)->createClientCredentialsGrantClient('Sistema de Biblioteca');

        return $this->postJson('/oauth/token', [
            'grant_type' => 'client_credentials', 'client_id' => $client->id,
            'client_secret' => $client->plainSecret, 'scope' => $scopes,
        ])->assertOk()->assertJsonPath('expires_in', 3600)->json('access_token');
    }

    public function test_scope_limits_and_current_token_revocation(): void
    {
        $token = $this->oauthToken('materias:read');
        $headers = ['Authorization' => 'Bearer '.$token];
        $this->getJson('/api/me', $headers)->assertOk()->assertJsonPath('tipo_consumidor', 'oauth2_client');
        $this->getJson('/api/estudiantes', $headers)->assertForbidden();
        $this->getJson('/api/materias', $headers)->assertOk();
        $this->postJson('/api/estudiantes', [], $headers)->assertForbidden();
        $this->postJson('/api/logout', [], $headers)->assertOk();
        $this->getJson('/api/me', $headers)->assertUnauthorized();
        $this->assertDatabaseHas('oauth_access_tokens', ['revoked' => true]);
    }

    public function test_client_secret_is_required_and_password_grant_is_disabled(): void
    {
        $client = app(ClientRepository::class)->createClientCredentialsGrantClient('Biblioteca');
        $this->postJson('/oauth/token', ['grant_type' => 'client_credentials', 'client_id' => $client->id, 'client_secret' => 'incorrecto'])->assertUnauthorized();
        $this->postJson('/oauth/token', ['grant_type' => 'password'])->assertBadRequest()->assertJsonPath('error', 'unsupported_grant_type');
    }

    public function test_expired_signed_oauth_token_returns_401(): void
    {
        $token = $this->oauthToken('estudiantes:read');
        $claims = json_decode(base64_decode(explode('.', $token)[1]), true);
        $claims['iat'] = time() - 7200;
        $claims['nbf'] = time() - 7200;
        $claims['exp'] = time() - 3600;
        $expired = JWT::encode($claims, config('passport.private_key'), 'RS256');
        $this->getJson('/api/estudiantes', ['Authorization' => 'Bearer '.$expired])->assertUnauthorized();
    }
}
