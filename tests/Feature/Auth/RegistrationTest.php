<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    #[DataProvider('selfAssignableRoles')]
    public function test_new_users_can_register_with_a_role(string $role): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => $role,
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));

        $user = User::query()->sole();
        $this->assertSame($role, $user->role->value);
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function selfAssignableRoles(): array
    {
        return ['candidate' => ['candidate'], 'employer' => ['employer']];
    }

    #[DataProvider('refusedRoles')]
    public function test_other_roles_are_refused(?string $role): void
    {
        $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role' => $role,
        ])->assertSessionHasErrors('role');

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    /**
     * @return array<string, array{string|null}>
     */
    public static function refusedRoles(): array
    {
        return ['admin' => ['admin'], 'unknown' => ['owner'], 'missing' => [null]];
    }
}
