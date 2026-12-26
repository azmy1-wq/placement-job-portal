<?php

namespace Tests\Feature;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApplicationPolicyTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_applicant_the_recruiter_and_admins_can_view_an_application(): void
    {
        $application = Application::factory()->create();

        $this->assertTrue($application->candidateProfile->user->can('view', $application));
        $this->assertTrue($application->opportunity->company->owner->can('view', $application));
        $this->assertTrue(User::factory()->admin()->create()->can('view', $application));

        $this->assertFalse(CandidateProfile::factory()->create()->user->can('view', $application));
        $this->assertFalse(Company::factory()->create()->owner->can('view', $application));
    }

    public function test_only_the_recruiter_can_change_the_status(): void
    {
        $application = Application::factory()->create();

        $this->assertTrue($application->opportunity->company->owner->can('updateStatus', $application));

        $this->assertFalse(Company::factory()->create()->owner->can('updateStatus', $application));
        $this->assertFalse($application->candidateProfile->user->can('updateStatus', $application));
        $this->assertFalse(User::factory()->admin()->create()->can('updateStatus', $application));
    }

    public function test_only_the_applicant_can_withdraw_and_only_while_it_is_open(): void
    {
        $application = Application::factory()->create();
        $applicant = $application->candidateProfile->user;

        $this->assertTrue($applicant->can('withdraw', $application));
        $this->assertFalse(CandidateProfile::factory()->create()->user->can('withdraw', $application));
        $this->assertFalse($application->opportunity->company->owner->can('withdraw', $application));

        $application->status = ApplicationStatus::Hired;
        $this->assertFalse($applicant->can('withdraw', $application));
    }

    public function test_only_a_candidate_with_a_profile_can_apply_to_an_active_opportunity(): void
    {
        $active = Opportunity::factory()->published()->create();
        $candidate = CandidateProfile::factory()->create()->user;

        $this->assertTrue($candidate->can('create', [Application::class, $active]));

        $this->assertFalse($candidate->can('create', [Application::class, Opportunity::factory()->expired()->create()]));
        $this->assertFalse(User::factory()->create()->can('create', [Application::class, $active]));
        $this->assertFalse($active->company->owner->can('create', [Application::class, $active]));
    }

    public function test_an_employer_sees_a_candidate_profile_only_after_an_application(): void
    {
        $application = Application::factory()->create();
        $profile = $application->candidateProfile;

        $this->assertTrue($application->opportunity->company->owner->can('view', $profile));
        $this->assertFalse(Company::factory()->create()->owner->can('view', $profile));
    }
}
