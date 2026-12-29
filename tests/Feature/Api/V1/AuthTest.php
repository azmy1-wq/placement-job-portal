<?php

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    private function registration(mixed $role): array
    {
        return [
            'name' => 'New User',
            'email' => 'new@example.com',
            'password' => 'a-long-password',
            'password_confirmation' => 'a-long-password',
            'role' => $role,
        ];
    }

    #[DataProvider('openRoles')]
    public function test_candidates_and_employers_register_and_get_their_role(string $role): void
    {
        $token = $this->postJson('/api/v1/register', $this->registration($role))
            ->assertCreated()
            ->assertJsonPath('data.role', $role)
            ->assertJsonMissingPath('data.password')
            ->json('meta.token');

        $this->assertSame($role, User::query()->sole()->role->value);
        $this->withToken($token)->getJson('/api/v1/me')->assertOk()->assertJsonPath('data.email', 'new@example.com');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function openRoles(): array
    {
        return ['candidate' => ['candidate'], 'employer' => ['employer']];
    }

    #[DataProvider('refusedRoles')]
    public function test_nobody_can_register_as_admin_or_with_an_unknown_role(mixed $role): void
    {
        $this->postJson('/api/v1/register', $this->registration($role))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('role');

        $this->assertDatabaseEmpty('users');
    }

    /**
     * @return array<string, array{mixed}>
     */
    public static function refusedRoles(): array
    {
        return ['admin' => ['admin'], 'unknown' => ['owner'], 'missing' => [null], 'list' => [['candidate']]];
    }

    #[DataProvider('openRoles')]
    public function test_login_returns_a_token_that_works_until_logout(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);

        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.role', $role)
            ->assertJsonPath('meta.token_type', 'Bearer')
            ->json('meta.token');

        $this->assertNotSame($token, PersonalAccessToken::query()->sole()->token);
        $this->withToken($token)->postJson('/api/v1/logout')->assertNoContent();

        // Each real request starts with a fresh guard.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_a_token_expires(): void
    {
        $token = User::factory()->create()->createToken('api')->plainTextToken;

        $this->travel(config('sanctum.expiration') + 1)->minutes();

        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_changing_the_password_revokes_the_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('api');

        $this->actingAs($user)->put('/password', [
            'current_password' => 'password',
            'password' => 'another-long-password',
            'password_confirmation' => 'another-long-password',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_wrong_credentials_look_the_same_and_are_limited(): void
    {
        $user = User::factory()->create();

        $wrongPassword = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        $unknownEmail = $this->postJson('/api/v1/login', ['email' => 'nobody@example.com', 'password' => 'wrong'])->assertUnprocessable();
        $this->assertSame($wrongPassword->json(), $unknownEmail->json());

        foreach (range(2, 5) as $attempt) {
            $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnprocessable();
        }

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertTooManyRequests();
        $this->assertDatabaseEmpty('personal_access_tokens');
    }

    public function test_a_suspended_account_cannot_use_the_api(): void
    {
        $user = User::factory()->suspended()->create();

        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])->assertForbidden();
        $this->withToken($user->createToken('api')->plainTextToken)->getJson('/api/v1/me')->assertForbidden();
    }

    #[DataProvider('roleGuards')]
    public function test_a_role_cannot_call_the_endpoints_of_another(string $role, string $method, string $url): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]), 'sanctum')
            ->json($method, "/api/v1{$url}")
            ->assertForbidden()
            ->assertJsonPath('message', 'Your account type cannot do this.');
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function roleGuards(): array
    {
        return [
            'candidate creates an opportunity' => ['candidate', 'POST', '/opportunities'],
            'admin creates an opportunity' => ['admin', 'POST', '/opportunities'],
        ];
    }

    public function test_guests_and_unverified_accounts_are_refused_in_json(): void
    {
        // No Accept header on purpose: the API must not answer with a redirect.
        $this->post('/api/v1/opportunities')->assertUnauthorized()->assertExactJson(['message' => 'Unauthenticated.']);

        $this->actingAs(User::factory()->employer()->unverified()->create(), 'sanctum')
            ->post('/api/v1/opportunities')
            ->assertForbidden()
            ->assertHeader('Content-Type', 'application/json');
    }
}
