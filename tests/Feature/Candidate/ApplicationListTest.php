<?php

namespace Tests\Feature\Candidate;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Services\ApplicationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApplicationListTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_candidate_follows_only_their_own_applications_without_the_note(): void
    {
        $opportunity = Opportunity::factory()->published()->for(Company::factory()->verified())->create();
        $mine = Application::factory()->for($opportunity)->create();
        Application::factory()->for($opportunity)->create();
        app(ApplicationService::class)->changeStatus($mine, ApplicationStatus::UnderReview, $opportunity->company->owner, 'Private note');

        $this->actingAs($mine->candidateProfile->user)->get('/applications')->assertOk()->assertDontSee('Private note')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Candidate/Applications')
                ->has('applications.data', 1)
                ->where('applications.data.0.id', $mine->id)
                ->where('applications.data.0.history.0.to_status', 'under_review'));

        $this->get('/applications?status=hired')->assertInertia(fn (Assert $page) => $page->has('applications.data', 0));
    }

    public function test_a_candidate_without_a_profile_sees_an_empty_list_and_other_roles_nothing(): void
    {
        Application::factory()->create();

        $this->actingAs(User::factory()->create())->get('/applications')
            ->assertInertia(fn (Assert $page) => $page->has('applications.data', 0));
        $this->actingAs(User::factory()->employer()->create())->get('/applications')->assertForbidden();
    }
}
