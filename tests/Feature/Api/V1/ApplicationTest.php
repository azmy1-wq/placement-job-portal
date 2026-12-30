<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ApplicationStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\ApplicationStatusChangedNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\SendQueuedNotifications;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Feature\Candidate\ApplicationTest as ResumeFiles;
use Tests\TestCase;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    private CandidateProfile $profile;

    private Opportunity $opportunity;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->profile = CandidateProfile::factory()->create();
        $this->opportunity = Opportunity::factory()->published()->create();
    }

    private function apply(?UploadedFile $resume = null): TestResponse
    {
        return $this->actingAs($this->profile->user, 'sanctum')
            ->post("/api/v1/opportunities/{$this->opportunity->id}/apply", array_filter(['cover_letter' => 'I would like to join.', 'resume' => $resume]));
    }

    private function application(): Application
    {
        return Application::factory()->for($this->profile)->for($this->opportunity)->create();
    }

    private function move(Application $application, string $status, User $user): TestResponse
    {
        return $this->actingAs($user, 'sanctum')->patchJson("/api/v1/applications/{$application->id}/status", ['status' => $status]);
    }

    public function test_a_candidate_applies_once_and_the_duplicate_is_a_conflict(): void
    {
        $this->apply()->assertCreated()
            ->assertJsonPath('data.status', 'submitted')
            ->assertJsonPath('data.opportunity_id', $this->opportunity->id);

        $this->apply(ResumeFiles::pdf())->assertConflict()->assertExactJson(['message' => 'You have already applied to this opportunity.']);

        $this->assertDatabaseCount('applications', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_a_closed_opportunity_refuses_applications(): void
    {
        $this->opportunity->forceFill(['status' => 'closed'])->save();

        $this->apply()->assertConflict();
        $this->assertDatabaseEmpty('applications');
    }

    public function test_a_valid_transition_returns_the_next_steps(): void
    {
        $this->move($this->application(), 'under_review', $this->opportunity->company->owner)
            ->assertOk()
            ->assertJsonPath('data.status', 'under_review')
            ->assertJsonPath('data.next_statuses', ['shortlisted', 'rejected']);
    }

    #[DataProvider('invalidStatuses')]
    public function test_an_invalid_transition_is_unprocessable(string $from, string $to): void
    {
        $application = $this->application();
        $application->forceFill(['status' => $from])->save();

        $this->move($application, $to, $this->opportunity->company->owner)->assertUnprocessable()->assertJsonStructure(['message']);

        $this->assertSame($from, $application->refresh()->status->value);
        $this->assertDatabaseEmpty('activity_logs');
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidStatuses(): array
    {
        return [
            'skips steps' => ['submitted', 'hired'],
            'goes back' => ['interview', 'under_review'],
            'leaves a final status' => ['rejected', 'under_review'],
            'withdraws for the candidate' => ['submitted', 'withdrawn'],
            'unknown status' => ['submitted', 'promoted'],
        ];
    }

    public function test_only_the_employer_who_received_it_can_change_the_status(): void
    {
        $application = $this->application();

        $this->move($application, 'under_review', $this->profile->user)->assertForbidden();
        $this->move($application, 'under_review', Company::factory()->verified()->create()->owner)->assertForbidden();
        $this->move($application, 'under_review', User::factory()->admin()->create())->assertForbidden();

        $this->assertSame(ApplicationStatus::Submitted, $application->refresh()->status);
    }

    public function test_a_status_change_alerts_only_the_candidate(): void
    {
        Notification::fake();

        $this->move($this->application(), 'under_review', $this->opportunity->company->owner)->assertOk();

        Notification::assertCount(1);
        Notification::assertSentTo($this->profile->user, ApplicationStatusChangedNotification::class,
            fn (ApplicationStatusChangedNotification $notification): bool => $notification->toArray($this->profile->user)['to'] === 'under_review');
    }

    public function test_the_alert_goes_through_the_queue_and_a_refused_change_sends_none(): void
    {
        Queue::fake();
        $application = $this->application();
        $employer = $this->opportunity->company->owner;

        $this->move($application, 'hired', $employer)->assertUnprocessable();
        Queue::assertNothingPushed();

        $this->move($application, 'under_review', $employer)->assertOk();

        // One job for each channel: mail and database.
        Queue::assertPushedTimes(SendQueuedNotifications::class, 2);
        Queue::assertPushed(SendQueuedNotifications::class, fn (SendQueuedNotifications $job): bool => $job->notification instanceof ApplicationStatusChangedNotification
            && $job->notifiables->sole()->is($this->profile->user));
    }

    public function test_a_pdf_resume_is_stored_under_a_private_generated_name(): void
    {
        $this->apply(ResumeFiles::pdf('../../cv.pdf'))->assertCreated()
            ->assertJsonPath('data.has_resume', true)
            ->assertJsonMissingPath('data.resume_path');

        $path = Application::query()->sole()->resume_path;
        $this->assertMatchesRegularExpression('#^resumes/[0-9a-f-]{36}\.pdf$#', $path);
        Storage::disk('local')->assertExists($path);
    }

    #[DataProvider('maliciousFiles')]
    public function test_a_malicious_resume_is_refused(string $name, string $content): void
    {
        $this->apply(ResumeFiles::upload($name, $content))->assertUnprocessable()->assertJsonValidationErrors('resume');

        $this->assertDatabaseEmpty('applications');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function maliciousFiles(): array
    {
        $php = '<?php echo "not a resume";';
        $html = '<!DOCTYPE html><html><body><script>alert(1)</script></body></html>';

        return [
            'php' => ['shell.php', $php],
            'html' => ['page.html', $html],
            'php renamed to pdf' => ['shell.pdf', $php],
            'html renamed to pdf' => ['page.pdf', $html],
            'php after a pdf name' => ['resume.pdf.php', $php],
            'pdf content with a php name' => ['resume.php', "%PDF-1.4\n%%EOF\n"],
        ];
    }

    public function test_only_the_people_in_the_application_download_the_resume(): void
    {
        $id = $this->apply(ResumeFiles::pdf())->json('data.id');
        $url = "/api/v1/applications/{$id}/resume";

        foreach ([$this->profile->user, $this->opportunity->company->owner] as $user) {
            $this->actingAs($user, 'sanctum')->get($url)->assertOk()->assertDownload();
        }

        $outsiders = [CandidateProfile::factory()->create()->user, Company::factory()->verified()->create()->owner];
        foreach ($outsiders as $user) {
            $this->actingAs($user, 'sanctum')->get($url)->assertForbidden();
        }

        $this->assertSame(0, ActivityLog::query()->count());
        $this->app['auth']->forgetGuards();
        $this->get($url)->assertUnauthorized();
    }
}
