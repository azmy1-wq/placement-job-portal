<?php

namespace Tests\Feature\Admin;

use App\Enums\UserStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    public function test_an_admin_suspends_and_reactivates_an_account(): void
    {
        $user = User::factory()->create();
        $user->createToken('phone');

        $this->patch("/admin/users/{$user->id}/suspend")->assertSessionHasErrors('reason');
        $this->patch("/admin/users/{$user->id}/suspend", ['reason' => 'Spam'])->assertSessionHas('success');
        $this->patch("/admin/users/{$user->id}/suspend", ['reason' => 'Spam'])->assertSessionHas('error');

        $this->assertSame(UserStatus::Suspended, $user->refresh()->status);
        $this->assertSame(0, $user->tokens()->count());
        $this->assertEquals(['from' => 'active', 'to' => 'suspended', 'reason' => 'Spam'], ActivityLog::query()->sole()->properties);

        $this->patch("/admin/users/{$user->id}/reactivate")->assertSessionHas('success');
        $this->assertSame(UserStatus::Active, $user->refresh()->status);
    }

    public function test_an_admin_cannot_suspend_themselves(): void
    {
        $this->patch("/admin/users/{$this->admin->id}/suspend", ['reason' => 'Oops'])->assertForbidden();
        $this->assertSame(UserStatus::Active, $this->admin->refresh()->status);
    }

    public function test_the_list_is_searched_and_wildcards_match_nothing_special(): void
    {
        User::factory()->create(['name' => 'Amna Example', 'email' => 'amna@example.com']);
        User::factory()->employer()->create(['name' => 'Bilal Example', 'email' => 'bilal@example.com']);

        $this->get('/admin/users?q=amna')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Users/Index')->has('users.data', 1)->where('users.data.0.name', 'Amna Example'));
        $this->get('/admin/users?role=employer')->assertInertia(fn (Assert $page) => $page->has('users.data', 1));
        $this->get('/admin/users?q=am%25a')->assertInertia(fn (Assert $page) => $page->has('users.data', 0));
    }

    public function test_an_admin_reads_the_profile_and_applications_of_a_candidate(): void
    {
        $application = Application::factory()->create();

        $this->get("/admin/users/{$application->candidateProfile->user_id}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Users/Show')
                ->where('profile.headline', $application->candidateProfile->headline)
                ->has('applications', 1));
        $this->get("/admin/users/{$this->admin->id}")->assertOk();
    }

    public function test_other_roles_are_refused(): void
    {
        $target = User::factory()->create();

        foreach ([User::factory()->create(), User::factory()->employer()->create()] as $user) {
            $this->actingAs($user)->get('/admin/users')->assertForbidden();
            $this->get("/admin/users/{$target->id}")->assertForbidden();
            $this->patch("/admin/users/{$target->id}/suspend", ['reason' => 'x'])->assertForbidden();
            $this->get('/admin/skills')->assertForbidden();
            $this->post('/admin/skills', ['name' => 'Hacking'])->assertForbidden();
        }
    }
}
