<?php

namespace Tests\Feature;

use App\Enums\ActivityAction;
use App\Enums\ApplicationStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use App\Notifications\NewApplicationNotification;
use App\Services\ApplicationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class ApplicationStatusTest extends TestCase
{
    use RefreshDatabase;

    private Application $application;

    private User $candidate;

    private User $employer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->application = Application::factory()->create();
        $this->candidate = $this->application->candidateProfile->user;
        $this->employer = $this->application->opportunity->company->owner;
    }

    private function move(string $status, ?User $user = null)
    {
        return $this->actingAs($user ?? $this->employer)
            ->patch("/employer/applications/{$this->application->id}/status", ['status' => $status, 'note' => 'Private note']);
    }

    private function setStatus(ApplicationStatus $status): void
    {
        $this->application->forceFill(['status' => $status])->save();
    }

    public function test_a_status_change_is_saved_logged_and_announced_to_the_candidate(): void
    {
        Notification::fake();

        $this->move('under_review')->assertSessionHas('toast');

        $this->assertSame(ApplicationStatus::UnderReview, $this->application->refresh()->status);

        $history = $this->application->statusHistories()->sole();
        $this->assertSame(ApplicationStatus::Submitted, $history->from_status);
        $this->assertSame($this->employer->id, $history->changed_by);
        $this->assertSame('Private note', $history->note);

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::ApplicationStatusChanged, $log->action);
        $this->assertSame($this->employer->id, $log->user_id);
        $this->assertSame(['application', $this->application->id], [$log->subject_type, $log->subject_id]);
        $this->assertEquals(
            ['opportunity_id' => $this->application->opportunity_id, 'from' => 'submitted', 'to' => 'under_review'],
            $log->properties,
        );

        Notification::assertCount(1);
        Notification::assertSentTo($this->candidate, function (ApplicationStatusChangedNotification $notification): bool {
            $content = json_encode($notification->toArray($this->candidate)).$notification->toMail($this->candidate)->render();

            return $notification instanceof ShouldQueue
                && $notification->afterCommit === true
                && str_contains($content, 'Under review')
                && ! str_contains($content, 'Private note');
        });
    }

    public function test_every_transition_is_allowed_or_refused_as_designed(): void
    {
        Notification::fake();
        $forward = ['submitted' => 'under_review', 'under_review' => 'shortlisted', 'shortlisted' => 'interview', 'interview' => 'offered', 'offered' => 'hired'];

        foreach (ApplicationStatus::cases() as $from) {
            foreach (ApplicationStatus::cases() as $to) {
                $this->setStatus($from);
                $allowed = isset($forward[$from->value]) && in_array($to->value, [$forward[$from->value], 'rejected'], true);

                $this->move($to->value);

                $this->assertSame($allowed ? $to : $from, $this->application->refresh()->status, "{$from->value} to {$to->value}");
            }
        }

        // Five steps forward and five rejections.
        Notification::assertCount(10);
        $this->assertDatabaseCount('activity_logs', 10);
    }

    public function test_an_invalid_transition_is_explained(): void
    {
        $this->move('hired')->assertSessionHas('error');
        $this->move('withdrawn')->assertSessionHasErrors('status');

        $this->patchJson("/employer/applications/{$this->application->id}/status", ['status' => 'hired'])->assertUnprocessable();
    }

    public function test_only_the_employer_who_received_it_can_change_the_status(): void
    {
        $this->move('under_review', Company::factory()->create()->owner)->assertForbidden();
        $this->move('under_review', $this->candidate)->assertForbidden();
        $this->move('under_review', User::factory()->admin()->create())->assertForbidden();

        $this->assertDatabaseEmpty('activity_logs');
    }

    public function test_the_candidate_withdraws_and_the_employer_is_told(): void
    {
        Notification::fake();
        $url = "/applications/{$this->application->id}/withdraw";

        $this->actingAs($this->employer)->post($url)->assertForbidden();
        $this->actingAs($this->candidate)->post($url)->assertSessionHas('toast');

        $this->assertSame(ApplicationStatus::Withdrawn, $this->application->refresh()->status);
        $this->assertSame($this->candidate->id, ActivityLog::query()->sole()->user_id);
        Notification::assertCount(1);
        Notification::assertSentTo($this->employer, ApplicationStatusChangedNotification::class,
            fn ($notification) => str_contains($notification->toMail($this->employer)->render(), 'withdrew'));

        $this->post($url)->assertForbidden();
    }

    public function test_a_first_application_and_one_after_a_withdrawal_both_tell_the_employer(): void
    {
        Notification::fake();
        $service = app(ApplicationService::class);
        $first = Application::factory()->make()->candidateProfile;

        $service->apply($first, $this->application->opportunity, 'Hello', null);
        Notification::assertSentToTimes($this->employer, NewApplicationNotification::class, 1);
        Notification::assertCount(1);
        $this->assertDatabaseEmpty('activity_logs');

        $this->setStatus(ApplicationStatus::Withdrawn);
        $service->apply($this->application->candidateProfile, $this->application->opportunity, 'Hello again', null);
        Notification::assertSentTo($this->employer, ApplicationStatusChangedNotification::class);
        $this->assertDatabaseCount('activity_logs', 1);
    }

    public function test_the_notification_is_queued_only_after_the_commit(): void
    {
        config(['queue.default' => 'database']);
        $service = app(ApplicationService::class);

        DB::transaction(function () use ($service): void {
            $service->changeStatus($this->application, ApplicationStatus::UnderReview, $this->employer);
            $this->assertDatabaseEmpty('jobs');
        });

        // One job for each channel.
        $this->assertDatabaseCount('jobs', 2);

        $this->artisan('queue:work', ['--stop-when-empty' => true, '--quiet' => true]);
        $this->assertDatabaseEmpty('jobs');
        $this->assertDatabaseEmpty('failed_jobs');
        $this->assertSame('under_review', $this->candidate->notifications()->sole()->data['to']);
    }

    public function test_a_rollback_leaves_no_status_log_or_notification(): void
    {
        Notification::fake();

        try {
            DB::transaction(function (): void {
                app(ApplicationService::class)->changeStatus($this->application, ApplicationStatus::UnderReview, $this->employer);

                throw new RuntimeException('Something else failed.');
            });
        } catch (RuntimeException) {
            // Expected.
        }

        $this->assertSame(ApplicationStatus::Submitted, $this->application->refresh()->status);
        $this->assertDatabaseEmpty('activity_logs');
        $this->assertDatabaseEmpty('application_status_histories');
    }

    public function test_the_employer_sees_the_applicants_of_their_own_opportunity(): void
    {
        $url = "/employer/opportunities/{$this->application->opportunity_id}/applications";

        $this->actingAs($this->employer)->get($url)->assertInertia(fn (Assert $page) => $page
            ->component('Employer/Opportunities/Applicants')
            ->has('applicants.data', 1)
            ->where('applicants.data.0.next_statuses', ['under_review', 'rejected'])
            ->where('applicants.data.0.candidate.email', $this->candidate->email)
            ->missing('applicants.data.0.resume_path'));

        $this->actingAs(Company::factory()->create()->owner)->get($url)->assertForbidden();
    }

    public function test_deleting_an_account_removes_its_notifications_and_keeps_the_log(): void
    {
        $this->move('under_review');
        $this->assertDatabaseCount('notifications', 1);
        $this->actingAs($this->candidate)->post("/applications/{$this->application->id}/withdraw");

        $this->delete('/profile', ['password' => 'password'])->assertRedirect('/');

        $this->assertModelMissing($this->candidate);
        $this->assertSame(0, DB::table('notifications')->where('notifiable_id', $this->candidate->id)->count());
        $this->assertSame([$this->employer->id, null], ActivityLog::query()->orderBy('id')->pluck('user_id')->all());
    }
}
