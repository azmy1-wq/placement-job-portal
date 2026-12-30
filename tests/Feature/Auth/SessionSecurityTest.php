<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SessionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->post('/login', ['email' => $this->user->email, 'password' => 'password'])->assertRedirect();
        $this->nextRequest();
        $this->get('/profile')->assertOk();
        $this->nextRequest();
    }

    /**
     * Each real request reads the user from the database again.
     */
    private function nextRequest(): void
    {
        $this->app['auth']->forgetGuards();
    }

    public function test_a_password_changed_on_another_device_ends_this_session(): void
    {
        User::query()->findOrFail($this->user->id)->update(['password' => 'changed-elsewhere']);

        $this->get('/profile')->assertRedirect('/login');
    }

    public function test_the_device_that_changes_the_password_stays_signed_in(): void
    {
        $this->put('/password', [
            'current_password' => 'password',
            'password' => 'another-long-password',
            'password_confirmation' => 'another-long-password',
        ])->assertSessionHasNoErrors();
        $this->nextRequest();

        $this->get('/profile')->assertOk();
    }
}
