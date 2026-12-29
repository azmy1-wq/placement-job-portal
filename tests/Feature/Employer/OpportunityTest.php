<?php

namespace Tests\Feature\Employer;

use App\Enums\OpportunityStatus;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class OpportunityTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'title' => 'Junior PHP developer',
            'description' => 'Build and test features.',
            'type' => 'full_time',
            'work_mode' => 'hybrid',
            'city' => 'Riverton',
            'min_years_experience' => 0,
            'salary_min' => 30000,
            'salary_max' => 35000,
            'currency' => 'USD',
            'deadline_at' => now()->addMonth()->toIso8601String(),
            ...$overrides,
        ];
    }

    public function test_employer_creates_a_draft_for_their_own_company(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $skill = Skill::factory()->create();

        $this->actingAs($company->owner)->post('/employer/opportunities', $this->payload([
            'skills' => [['id' => $skill->id, 'is_required' => true]],
            'company_id' => $other->id,
            'status' => 'published',
        ]))->assertSessionHasNoErrors();

        $opportunity = Opportunity::query()->sole();
        $this->assertSame($company->id, $opportunity->company_id);
        $this->assertSame($company->owner_id, $opportunity->posted_by);
        $this->assertSame(OpportunityStatus::Draft, $opportunity->status);
        $this->assertTrue($opportunity->skills()->whereKey($skill->id)->exists());
    }

    public function test_employer_updates_and_deletes_their_opportunity(): void
    {
        $opportunity = Opportunity::factory()->create();
        $this->actingAs($opportunity->company->owner);

        $this->get("/employer/opportunities/{$opportunity->id}/edit")->assertOk();
        $this->put("/employer/opportunities/{$opportunity->id}", $this->payload(['title' => 'New title']))->assertSessionHasNoErrors();
        $this->assertSame('New title', $opportunity->refresh()->title);

        $this->delete("/employer/opportunities/{$opportunity->id}")->assertSessionHas('success');
        $this->assertModelMissing($opportunity);
    }

    public function test_employer_a_gets_403_on_the_opportunity_of_employer_b(): void
    {
        $employerA = Company::factory()->verified()->create()->owner;
        $opportunityOfB = Opportunity::factory()->create(['title' => 'Belongs to B']);
        $url = "/employer/opportunities/{$opportunityOfB->id}";
        $this->actingAs($employerA);

        $this->get("{$url}/edit")->assertForbidden();
        $this->put($url, $this->payload())->assertForbidden();
        $this->patch("{$url}/submit")->assertForbidden();
        $this->patch("{$url}/close")->assertForbidden();
        $this->delete($url)->assertForbidden();

        $this->assertSame('Belongs to B', $opportunityOfB->refresh()->title);
    }

    public function test_the_list_only_contains_the_employers_own_opportunities(): void
    {
        $own = Opportunity::factory()->create();
        Opportunity::factory()->create();

        $this->actingAs($own->company->owner)->get('/employer/opportunities')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Employer/Opportunities/Index')
                ->has('opportunities.data', 1)
                ->where('opportunities.data.0.id', $own->id));
    }

    public function test_input_is_validated(): void
    {
        $this->actingAs(Company::factory()->create()->owner)
            ->post('/employer/opportunities', $this->payload([
                'type' => 'gig',
                'city' => null,
                'salary_max' => 10,
                'deadline_at' => now()->subDay()->toIso8601String(),
            ]))
            ->assertSessionHasErrors(['type', 'city', 'salary_max', 'deadline_at']);

        $this->assertDatabaseEmpty('opportunities');
    }

    public function test_an_expired_deadline_can_stay_when_it_is_not_changed(): void
    {
        $opportunity = Opportunity::factory()->published()->create(['deadline_at' => now()->subDay()->startOfMinute()]);
        $this->actingAs($opportunity->company->owner);

        $this->put("/employer/opportunities/{$opportunity->id}", $this->payload(['deadline_at' => $opportunity->deadline_at->toIso8601String()]))
            ->assertSessionHasNoErrors();
        $this->put("/employer/opportunities/{$opportunity->id}", $this->payload(['deadline_at' => now()->subWeek()->toIso8601String()]))
            ->assertSessionHasErrors('deadline_at');
    }

    public function test_only_a_verified_company_can_submit_for_review(): void
    {
        $pending = Opportunity::factory()->create();
        $verified = Opportunity::factory()->for(Company::factory()->verified())->create();

        $this->actingAs($pending->company->owner)->patch("/employer/opportunities/{$pending->id}/submit")->assertForbidden();
        $this->actingAs($verified->company->owner)->patch("/employer/opportunities/{$verified->id}/submit")->assertSessionHas('success');

        $this->assertSame(OpportunityStatus::Draft, $pending->refresh()->status);
        $this->assertSame(OpportunityStatus::PendingReview, $verified->refresh()->status);
        $this->assertNotNull($verified->submitted_at);
        $this->assertNull($verified->published_at);
        $this->get("/opportunities/{$pending->slug}")->assertForbidden();
    }

    public function test_only_a_published_opportunity_can_be_closed(): void
    {
        $opportunity = Opportunity::factory()->published()->create();
        $this->actingAs($opportunity->company->owner);

        $this->patch("/employer/opportunities/{$opportunity->id}/close")->assertSessionHas('success');
        $this->assertSame(OpportunityStatus::Closed, $opportunity->refresh()->status);

        $this->patch("/employer/opportunities/{$opportunity->id}/close")->assertSessionHas('error');
        $this->patchJson("/employer/opportunities/{$opportunity->id}/close")->assertConflict();
    }

    public function test_an_opportunity_with_applications_cannot_be_deleted(): void
    {
        $opportunity = Application::factory()->create()->opportunity;

        $this->actingAs($opportunity->company->owner)->delete("/employer/opportunities/{$opportunity->id}")->assertSessionHas('error');

        $this->assertModelExists($opportunity);
    }

    public function test_the_owner_cannot_edit_an_opportunity_removed_by_an_admin(): void
    {
        $opportunity = Opportunity::factory()->removed()->create();

        $this->actingAs($opportunity->company->owner)
            ->put("/employer/opportunities/{$opportunity->id}", $this->payload())
            ->assertForbidden();
    }

    public function test_an_employer_without_a_company_cannot_create_an_opportunity(): void
    {
        $this->actingAs(User::factory()->employer()->create());

        $this->get('/employer/opportunities/create')->assertRedirect('/employer/company');
        $this->post('/employer/opportunities', $this->payload())->assertForbidden();
    }
}
