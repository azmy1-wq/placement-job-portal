<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CandidateEducation;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_gets_its_own_dashboard(): void
    {
        $pages = [
            'candidate' => 'Candidate/Dashboard',
            'employer' => 'Employer/Dashboard',
            'admin' => 'Admin/Dashboard',
        ];

        foreach ($pages as $role => $component) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get('/dashboard')
                ->assertInertia(fn (Assert $page) => $page->component($component)->where('auth.user.role', $role));
        }
    }

    public function test_a_new_candidate_sees_empty_figures(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('completeness.percent', 0)
                ->where('applications.active', 0)
                ->where('applications.total', 0)
                ->has('timeline', 0)
                ->where('openOpportunities', 0));
    }

    public function test_profile_completeness_follows_the_saved_profile(): void
    {
        $profile = CandidateProfile::factory()->create(['bio' => null]);
        $this->actingAs($profile->user);

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('completeness.percent', 50)
            ->where('completeness.steps.1', ['key' => 'bio', 'done' => false]));

        $profile->update(['bio' => 'Hello']);
        $profile->skills()->attach(Skill::factory()->create(), ['proficiency' => 3]);
        CandidateEducation::factory()->for($profile)->create();

        $this->actingAs($profile->user->fresh())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('completeness.percent', 100));
    }

    public function test_candidate_counts_only_their_own_active_applications(): void
    {
        $profile = CandidateProfile::factory()->create();
        foreach (['submitted', 'submitted', 'interview', 'hired', 'rejected', 'withdrawn'] as $status) {
            Application::factory()->for($profile)->create(['status' => $status]);
        }
        Application::factory()->create();

        $this->actingAs($profile->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('applications.active', 3)
                ->where('applications.total', 6)
                ->has('applications.by_status', 5)
                ->where('applications.by_status.0', ['status' => 'submitted', 'count' => 2])
                ->where('applications.by_status.3', ['status' => 'interview', 'count' => 1]));
    }

    public function test_the_timeline_shows_the_candidates_latest_changes_first(): void
    {
        $profile = CandidateProfile::factory()->create();
        $open = Application::factory()->for($profile)->create();
        $closed = Application::factory()->for($profile)->for(Opportunity::factory()->closed())->create();
        $this->addHistory($open, 'submitted', daysAgo: 3);
        $this->addHistory($closed, 'rejected', daysAgo: 1);
        $this->addHistory(Application::factory()->create(), 'hired', daysAgo: 0);

        $this->actingAs($profile->user)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->has('timeline', 2)
                ->where('timeline.0.status', 'rejected')
                ->where('timeline.0.slug', $closed->opportunity->slug)
                ->missing('timeline.0.note')
                ->where('timeline.1.opportunity', $open->opportunity->title)
                ->where('timeline.1.slug', $open->opportunity->slug));
    }

    public function test_open_opportunities_leave_out_drafts_and_expired_ones(): void
    {
        Opportunity::factory()->published()->create();
        Opportunity::factory()->expired()->create();
        Opportunity::factory()->create();

        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('openOpportunities', 1));
    }

    public function test_an_employer_without_a_company_gets_no_figures(): void
    {
        $this->actingAs(User::factory()->employer()->create())->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('company', null)->where('jobs', null)->where('applicants', null));
    }

    public function test_employer_counts_only_their_own_opportunities(): void
    {
        $company = Company::factory()->create();
        Opportunity::factory()->for($company)->published()->create();
        Opportunity::factory()->for($company)->expired()->create();
        Opportunity::factory()->for($company)->closed()->create();
        Opportunity::factory()->for($company)->count(3)->create();
        Opportunity::factory()->published()->create();

        $this->actingAs($company->owner)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->where('company', ['name' => $company->name, 'verification_status' => 'pending'])
                ->where('jobs', ['published' => 2, 'expired' => 1, 'pending' => 3]));
    }

    public function test_the_funnel_counts_every_stage_an_application_reached(): void
    {
        $company = Company::factory()->create();
        $first = Opportunity::factory()->for($company)->published()->create();
        $second = Opportunity::factory()->for($company)->published()->create();
        $candidate = CandidateProfile::factory()->create();

        Application::factory()->for($candidate)->for($first)->create();
        Application::factory()->for($candidate)->for($second)->create(['status' => 'hired']);
        $rejected = Application::factory()->for($first)->create(['status' => 'rejected']);
        $this->addHistory($rejected, 'shortlisted', daysAgo: 2);
        $this->addHistory($rejected, 'rejected', daysAgo: 1);
        Application::factory()->create(['status' => 'hired']);

        $this->actingAs($company->owner)->get('/dashboard')
            ->assertInertia(fn (Assert $page) => $page->where('applicants', [
                'people' => 2,
                'applications' => 3,
                'shortlisted' => 2,
                'interview' => 1,
                'hired' => 1,
            ]));
    }

    private function addHistory(Application $application, string $status, int $daysAgo): void
    {
        $history = $application->statusHistories()->make(['to_status' => ApplicationStatus::from($status)]);
        $history->created_at = now()->subDays($daysAgo);
        $history->save();
    }

    public function test_a_candidate_can_withdraw_while_the_opportunity_is_offline(): void
    {
        $application = Application::factory()->for(Opportunity::factory()->pendingReview())->create();
        $this->addHistory($application, 'submitted', daysAgo: 1);
        $candidate = $application->candidateProfile->user;

        $this->actingAs($candidate)->get('/dashboard')->assertInertia(fn (Assert $page) => $page
            ->where('timeline.0.slug', null)
            ->where('timeline.0.withdraw_id', $application->id));

        $this->post("/applications/{$application->id}/withdraw")->assertSessionHas('toast');
        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('timeline.0.withdraw_id', null));
    }
}
