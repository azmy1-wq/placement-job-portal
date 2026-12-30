<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ResumeDownloadTest extends TestCase
{
    use RefreshDatabase;

    private Application $application;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::disk('local')->put('resumes/file.pdf', '%PDF-1.4');
        $this->application = Application::factory()
            ->for(CandidateProfile::factory()->for(User::factory()->state(['name' => 'Ana "../" Li'])))
            ->create(['resume_path' => 'resumes/file.pdf']);
        $this->url = "/applications/{$this->application->id}/resume";
    }

    public function test_the_applicant_the_employer_and_admins_can_download_it(): void
    {
        $admin = User::factory()->admin()->create();

        foreach ([$this->application->candidateProfile->user, $this->application->opportunity->company->owner, $admin] as $user) {
            $response = $this->actingAs($user)->get($this->url)->assertOk()->assertDownload('ana-li-resume.pdf');

            $response->assertHeader('X-Content-Type-Options', 'nosniff');
            $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
            $this->assertSame('%PDF-1.4', $response->streamedContent());
        }

        // Only the admin's access is logged: the other two are part of the application.
        $this->assertSame($admin->id, ActivityLog::query()->sole()->user_id);
    }

    public function test_nobody_else_can(): void
    {
        $this->get($this->url)->assertRedirect('/login');
        $this->actingAs(CandidateProfile::factory()->create()->user)->get($this->url)->assertForbidden();
        $this->actingAs(Company::factory()->verified()->create()->owner)->get($this->url)->assertForbidden();
    }

    public function test_a_missing_file_is_not_found(): void
    {
        $this->actingAs($this->application->candidateProfile->user);

        Storage::disk('local')->delete('resumes/file.pdf');
        $this->get($this->url)->assertNotFound();

        $this->application->forceFill(['resume_path' => null])->save();
        $this->get($this->url)->assertNotFound();
    }

    public function test_laravel_does_not_serve_the_private_disk_itself(): void
    {
        $this->assertFalse(Route::has('storage.local'));
    }

    public function test_the_employer_loses_the_resume_and_contact_details_after_a_withdrawal(): void
    {
        $candidate = $this->application->candidateProfile->user;
        $employer = $this->application->opportunity->company->owner;
        $this->actingAs($candidate)->post("/applications/{$this->application->id}/withdraw")->assertSessionHas('toast');

        $this->actingAs($employer)->get($this->url)->assertForbidden();
        $this->assertFalse($employer->can('view', $this->application->candidateProfile));
        $this->get("/employer/opportunities/{$this->application->opportunity_id}/applications")
            ->assertInertia(fn (Assert $page) => $page
                ->where('applicants.data.0.status', 'withdrawn')
                ->where('applicants.data.0.has_resume', false)
                ->where('applicants.data.0.candidate.email', null)
                ->where('applicants.data.0.candidate.phone', null));

        $this->actingAs($candidate)->get($this->url)->assertOk();
    }
}
