<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CreateAdminTest extends TestCase
{
    use RefreshDatabase;

    private const QUESTION = 'Password (12 characters or more)';

    public function test_the_command_creates_an_admin_who_can_sign_in(): void
    {
        $this->artisan('portal:create-admin', ['email' => 'first-admin@example.com', 'name' => 'First Admin'])
            ->expectsQuestion(self::QUESTION, 'sample-password-only')
            ->assertSuccessful();

        $admin = User::query()->sole();
        $this->assertTrue($admin->hasRole(UserRole::Admin));

        $this->post('/login', ['email' => $admin->email, 'password' => 'sample-password-only']);
        $this->get('/admin/companies')->assertOk();
    }

    public function test_a_short_password_or_a_taken_email_is_refused(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->artisan('portal:create-admin', ['email' => 'new@example.com', 'name' => 'New'])
            ->expectsQuestion(self::QUESTION, 'short')->assertFailed();
        $this->artisan('portal:create-admin', ['email' => 'taken@example.com', 'name' => 'New'])
            ->expectsQuestion(self::QUESTION, 'sample-password-only')->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
