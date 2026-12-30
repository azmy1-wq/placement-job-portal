<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\CompanyAwaitingVerificationNotification;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function application(): Application
    {
        return Application::factory()
            ->for(Opportunity::factory()->published()->for(Company::factory()->verified()))
            ->create();
    }

    public function test_a_candidate_reads_a_status_change_in_the_inbox(): void
    {
        $application = $this->application();
        $candidate = $application->candidateProfile->user;
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::UnderReview, $application->opportunity->company->owner, 'Private note');

        $this->actingAs($candidate)->get('/notifications')->assertOk()->assertDontSee('Private note')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Notifications')
                ->where('unreadNotifications', 1)
                ->where('notifications.data.0.title', $application->opportunity->title)
                ->where('notifications.data.0.message', "{$application->opportunity->company->name} moved your application to: Under review.")
                ->where('notifications.data.0.read', false));

        $this->patch("/notifications/{$candidate->notifications()->sole()->id}/open")->assertRedirect('/applications');
        $this->assertSame(0, $candidate->unreadNotifications()->count());
    }

    public function test_nobody_opens_the_notification_of_someone_else(): void
    {
        $application = $this->application();
        $candidate = $application->candidateProfile->user;
        app(ApplicationService::class)->changeStatus($application, ApplicationStatus::UnderReview, $application->opportunity->company->owner);
        $id = $candidate->notifications()->sole()->id;

        $this->actingAs(User::factory()->create())->patch("/notifications/{$id}/open")->assertNotFound();
        $this->patch('/notifications/read');
        $this->assertSame(1, $candidate->unreadNotifications()->count());

        $this->actingAs($candidate)->patch('/notifications/read');
        $this->assertSame(0, $candidate->unreadNotifications()->count());
    }

    public function test_an_employer_learns_about_the_decisions_of_an_admin(): void
    {
        $company = Company::factory()->create();
        $opportunity = Opportunity::factory()->pendingReview()->for($company)->create();
        $this->actingAs(User::factory()->admin()->create());

        $this->patch("/admin/companies/{$company->id}/verify");
        $this->patch("/admin/opportunities/{$opportunity->id}/reject", ['reason' => 'No salary']);

        $this->assertEqualsCanonicalizing(
            ["{$company->name} is verified", "Changes needed: {$opportunity->title}"],
            $company->owner->notifications->pluck('data.title')->all(),
        );
        $this->actingAs($company->owner)->get('/notifications')->assertOk()->assertSee('Reason: No salary');
    }

    public function test_active_admins_learn_about_a_new_and_a_renamed_company(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $suspended = User::factory()->admin()->suspended()->create();
        $this->actingAs(User::factory()->employer()->create());

        $this->post('/employer/companies', ['name' => 'First name'])->assertSessionHasNoErrors();
        $company = Company::query()->sole();
        Notification::assertSentToTimes($admin, CompanyAwaitingVerificationNotification::class, 1);

        $this->put("/employer/companies/{$company->id}", ['name' => 'First name', 'city' => 'Lahore'])->assertSessionHasNoErrors();
        Notification::assertSentToTimes($admin, CompanyAwaitingVerificationNotification::class, 1);

        $this->put("/employer/companies/{$company->id}", ['name' => 'Second name'])->assertSessionHasNoErrors();
        Notification::assertSentToTimes($admin, CompanyAwaitingVerificationNotification::class, 2);
        Notification::assertNotSentTo($suspended, CompanyAwaitingVerificationNotification::class);
    }
}
