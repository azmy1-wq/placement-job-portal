<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) {
            $response = $this->get('/reset-password/'.$notification->token);

            $response->assertStatus(200);

            return true;
        });
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $response = $this->post('/reset-password', [
                'token' => $notification->token,
                'email' => $user->email,
                'password' => 'password',
                'password_confirmation' => 'password',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }

    public function test_the_forms_do_not_reveal_which_emails_have_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $answers = [];
        foreach ([$user->email, 'nobody@example.com'] as $email) {
            $this->post('/forgot-password', ['email' => $email])->assertSessionHasNoErrors();
            $answers['link'][] = session('status');

            $this->post('/reset-password', [
                'token' => 'guessed',
                'email' => $email,
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])->assertSessionHasErrors('email');
            $answers['reset'][] = session('errors')->first('email');
            $this->app['session']->flush();
        }

        $this->assertNotNull($answers['link'][0]);
        $this->assertSame($answers['link'][0], $answers['link'][1]);
        $this->assertSame($answers['reset'][0], $answers['reset'][1]);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
    }
}
