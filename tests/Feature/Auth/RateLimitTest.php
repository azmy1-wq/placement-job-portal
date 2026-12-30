<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_address_cannot_try_a_password_on_many_accounts(): void
    {
        // Without a password, because each real check is slowed down to 0.2 seconds.
        foreach (range(1, 30) as $number) {
            $this->post('/login', ['email' => "user{$number}@example.com"])->assertRedirect();
        }

        $this->post('/login', ['email' => 'user31@example.com', 'password' => 'password'])->assertTooManyRequests();
    }

    #[DataProvider('guestForms')]
    public function test_guest_forms_are_limited(string $url): void
    {
        foreach (range(1, 10) as $attempt) {
            $this->post($url)->assertRedirect();
        }

        $this->post($url)->assertTooManyRequests();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function guestForms(): array
    {
        return ['register' => ['/register'], 'forgot password' => ['/forgot-password'], 'reset password' => ['/reset-password']];
    }

    #[DataProvider('passwordChecks')]
    public function test_the_current_password_cannot_be_guessed_from_an_open_session(string $method, string $url, string $field): void
    {
        $this->actingAs(User::factory()->create());

        foreach (range(1, 6) as $attempt) {
            $this->call($method, $url, [$field => 'wrong'])->assertRedirect();
        }

        $this->call($method, $url, [$field => 'password'])->assertTooManyRequests();
        $this->assertDatabaseCount('users', 1);
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public static function passwordChecks(): array
    {
        return [
            'confirm password' => ['POST', '/confirm-password', 'password'],
            'change password' => ['PUT', '/password', 'current_password'],
            'delete account' => ['DELETE', '/profile', 'password'],
        ];
    }
}
