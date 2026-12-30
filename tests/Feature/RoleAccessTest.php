<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('forbiddenPages')]
    public function test_a_role_cannot_open_the_pages_of_another(string $role, string $url): void
    {
        $user = User::factory()->create(['role' => $role]);

        $this->actingAs($user)->get($url)->assertForbidden();
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function forbiddenPages(): array
    {
        return [
            'candidate on employer pages' => ['candidate', '/employer/opportunities'],
            'candidate on candidate search' => ['candidate', '/employer/candidates'],
            'admin on candidate search' => ['admin', '/employer/candidates'],
            'employer on admin companies' => ['employer', '/admin/companies'],
            'employer on admin opportunities' => ['employer', '/admin/opportunities'],
            'candidate on the activity log' => ['candidate', '/admin/activity'],
            'employer on analytics' => ['employer', '/admin/analytics'],
            'candidate on analytics' => ['candidate', '/admin/analytics'],
            'employer on candidate pages' => ['employer', '/candidate/profile'],
            'admin on employer pages' => ['admin', '/employer/opportunities'],
            'admin on candidate pages' => ['admin', '/candidate/profile'],
        ];
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/employer/opportunities')->assertRedirect('/login');
        $this->get('/candidate/profile')->assertRedirect('/login');
    }

    public function test_unverified_users_must_confirm_their_email_first(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/candidate/profile')
            ->assertRedirect('/verify-email');
    }

    public function test_a_suspended_user_is_signed_out(): void
    {
        $this->actingAs(User::factory()->suspended()->create())
            ->get('/dashboard')
            ->assertRedirect('/login');

        $this->assertGuest();
    }
}
