<?php

namespace Tests\Feature\Candidate;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;
use ZipArchive;

class ApplicationTest extends TestCase
{
    use RefreshDatabase;

    private Opportunity $opportunity;

    private CandidateProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->opportunity = Opportunity::factory()->published()->create();
        $this->profile = CandidateProfile::factory()->create();
    }

    /**
     * A real file, because UploadedFile::fake() guesses the type from the name and never reads the content.
     */
    public static function upload(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'resume');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, test: true);
    }

    public static function pdf(string $name = 'resume.pdf', int $padding = 0): UploadedFile
    {
        return self::upload($name, "%PDF-1.4\n%%EOF\n".str_repeat(' ', $padding));
    }

    /**
     * @param  list<string>  $entries
     */
    public static function archive(string $name, array $entries): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'resume');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);

        foreach ($entries as $entry) {
            $zip->addFromString($entry, '<xml/>');
        }

        $zip->close();

        return new UploadedFile($path, $name, test: true);
    }

    private function showUrl(): string
    {
        return "/opportunities/{$this->opportunity->slug}";
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function apply(array $data = [], ?User $user = null)
    {
        return $this->actingAs($user ?? $this->profile->user)
            ->from($this->showUrl())
            ->post("{$this->showUrl()}/applications", ['cover_letter' => 'I would like to join.', ...$data]);
    }

    private function assertState(string $state): void
    {
        $this->get($this->showUrl())->assertInertia(fn (Assert $page) => $page->where('apply.state', $state));
    }

    public function test_candidate_applies_with_a_private_resume(): void
    {
        $this->apply(['resume' => self::pdf('../my cv.pdf'), 'status' => 'hired'])
            ->assertSessionHasNoErrors()
            ->assertRedirect($this->showUrl())
            ->assertSessionHas('toast');

        $application = Application::query()->sole();
        $this->assertSame($this->profile->id, $application->candidate_profile_id);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertMatchesRegularExpression('#^resumes/[0-9a-f-]{36}\.pdf$#', $application->resume_path);
        Storage::disk('local')->assertExists($application->resume_path);

        $history = $application->statusHistories()->sole();
        $this->assertNull($history->from_status);
        $this->assertSame($this->profile->user_id, $history->changed_by);
        $this->assertState('applied');
    }

    public function test_a_word_document_is_accepted(): void
    {
        $this->apply(['resume' => self::archive('cv.DOCX', ['[Content_Types].xml', '_rels/.rels', 'word/document.xml'])])
            ->assertSessionHasNoErrors();

        $this->assertStringEndsWith('.docx', Application::query()->sole()->resume_path);
    }

    public function test_the_resume_is_optional(): void
    {
        $this->apply()->assertSessionHasNoErrors();

        $this->assertNull(Application::query()->sole()->resume_path);
    }

    /**
     * @param  callable(): array<string, mixed>  $data
     */
    #[DataProvider('invalidData')]
    public function test_invalid_input_is_refused(string $field, callable $data): void
    {
        $this->apply($data())->assertRedirect($this->showUrl())->assertSessionHasErrors($field);

        $this->assertDatabaseEmpty('applications');
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * @return array<string, array{string, callable}>
     */
    public static function invalidData(): array
    {
        return [
            'no cover letter' => ['cover_letter', fn () => ['cover_letter' => '  ']],
            'cover letter too long' => ['cover_letter', fn () => ['cover_letter' => str_repeat('a', 5001)]],
            'unsupported type' => ['resume', fn () => ['resume' => self::upload('resume.txt', 'Hello')]],
            'pdf named docx' => ['resume', fn () => ['resume' => self::pdf('resume.docx')]],
            'zip named docx' => ['resume', fn () => ['resume' => self::archive('resume.docx', ['notes.txt'])]],
            'renamed file' => ['resume', fn () => ['resume' => self::upload('resume.pdf', '<?php echo 1;')]],
            'too large' => ['resume', fn () => ['resume' => self::pdf(padding: 5120 * 1024)]],
        ];
    }

    public function test_a_second_application_is_refused(): void
    {
        $this->apply();
        $this->apply(['resume' => self::pdf()])->assertRedirect($this->showUrl())->assertSessionHas('error');

        $this->assertDatabaseCount('applications', 1);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_the_unique_index_stops_two_requests_sent_at_once(): void
    {
        // The other request saves its row after this one has checked, and just before it inserts.
        Event::listen('eloquent.creating: '.Application::class, fn () => Application::query()->toBase()->insert([
            'candidate_profile_id' => $this->profile->id,
            'opportunity_id' => $this->opportunity->id,
        ]));

        $this->apply(['resume' => self::pdf()])
            ->assertSessionHas('error', 'You have already applied to this opportunity.');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_applying_again_after_a_withdrawal_reopens_the_same_application(): void
    {
        Storage::disk('local')->put('resumes/old.pdf', '%PDF');
        $application = Application::factory()->for($this->profile)->for($this->opportunity)
            ->create(['status' => ApplicationStatus::Withdrawn, 'resume_path' => 'resumes/old.pdf', 'applied_at' => now()->subWeek()]);

        $this->actingAs($this->profile->user);
        $this->assertState('open');

        $this->apply(['cover_letter' => 'Second try', 'resume' => self::pdf()])->assertSessionHas('toast');

        $application->refresh();
        $this->assertDatabaseCount('applications', 1);
        $this->assertSame(ApplicationStatus::Submitted, $application->status);
        $this->assertSame('Second try', $application->cover_letter);
        $this->assertTrue($application->applied_at->isToday());
        $this->assertSame(ApplicationStatus::Withdrawn, $application->statusHistories()->sole()->from_status);
        $this->assertSame([$application->resume_path], Storage::disk('local')->allFiles());
    }

    public function test_an_ended_opportunity_explains_why_it_refuses(): void
    {
        foreach ([Opportunity::factory()->closed()->create(), Opportunity::factory()->expired()->create()] as $opportunity) {
            $this->opportunity = $opportunity;
            $this->apply()->assertRedirect($this->showUrl())->assertSessionHas('error');
        }

        $this->opportunity = Opportunity::factory()->create();
        $this->apply()->assertForbidden();
        $this->assertDatabaseEmpty('applications');
    }

    public function test_an_opportunity_closed_during_the_request_is_refused(): void
    {
        $stale = Opportunity::query()->findOrFail($this->opportunity->id);
        $this->opportunity->forceFill(['status' => 'closed'])->save();

        $this->expectExceptionMessage('no longer accepts applications');
        app(ApplicationService::class)->apply($this->profile, $stale, 'Hello', null);
    }

    public function test_only_candidates_can_apply(): void
    {
        $this->post("{$this->showUrl()}/applications")->assertRedirect('/login');
        $this->apply(user: Company::factory()->create()->owner)->assertForbidden();
        $this->apply(user: User::factory()->create())->assertSessionHas('error');

        $this->assertDatabaseEmpty('applications');
    }

    public function test_the_apply_state_depends_on_the_visitor(): void
    {
        $this->assertState('needs_login');

        foreach ([
            'needs_login' => User::factory()->unverified()->create(),
            'needs_profile' => User::factory()->create(),
            'not_candidate' => $this->opportunity->company->owner,
            'open' => $this->profile->user,
        ] as $state => $user) {
            $this->actingAs($user);
            $this->assertState($state);
        }
    }

    public function test_an_applicant_still_sees_their_application_after_the_offer_closes(): void
    {
        $this->opportunity = Opportunity::factory()->closed()->create();
        Application::factory()->for($this->profile)->for($this->opportunity)->create(['status' => ApplicationStatus::Interview]);

        $this->actingAs($this->profile->user)->get($this->showUrl())->assertInertia(fn (Assert $page) => $page
            ->where('apply.state', 'applied')
            ->where('apply.application.status', 'interview'));
    }

    public function test_a_guest_comes_back_to_the_form_after_logging_in(): void
    {
        $this->get("{$this->showUrl()}/apply")->assertRedirect('/login');

        $this->post('/login', ['email' => $this->profile->user->email, 'password' => 'password'])
            ->assertRedirect("{$this->showUrl()}/apply");
        $this->get("{$this->showUrl()}/apply")->assertRedirect("{$this->showUrl()}?apply=1");
    }
}
