<?php

namespace Tests\Feature\Api\V1;

use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
            ...$overrides,
        ];
    }

    public function test_an_employer_creates_and_updates_their_own_opportunity(): void
    {
        $company = Company::factory()->create();
        $other = Company::factory()->create();
        $this->actingAs($company->owner, 'sanctum');

        $id = $this->postJson('/api/v1/opportunities', $this->payload(['company_id' => $other->id, 'status' => 'published']))
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.company.name', $company->name)
            ->json('data.id');

        $this->putJson("/api/v1/opportunities/{$id}", $this->payload(['title' => 'Senior PHP developer']))
            ->assertOk()
            ->assertJsonPath('data.title', 'Senior PHP developer');

        $this->assertSame($company->id, Opportunity::query()->sole()->company_id);
    }

    public function test_an_employer_gets_403_on_the_opportunity_of_another_company(): void
    {
        $opportunity = Opportunity::factory()->create(['title' => 'Belongs to B']);
        $this->actingAs(Company::factory()->verified()->create()->owner, 'sanctum');

        $this->putJson("/api/v1/opportunities/{$opportunity->id}", $this->payload())->assertForbidden();
        $this->patchJson("/api/v1/opportunities/{$opportunity->id}/submit")->assertForbidden();
        $this->getJson("/api/v1/opportunities/{$opportunity->id}")->assertForbidden();

        $this->assertSame('Belongs to B', $opportunity->refresh()->title);
        $this->assertSame('draft', $opportunity->status->value);
    }

    public function test_invalid_input_is_refused_field_by_field(): void
    {
        $this->actingAs(Company::factory()->create()->owner, 'sanctum')
            ->postJson('/api/v1/opportunities', $this->payload(['title' => '', 'type' => 'gig', 'city' => null]))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'type', 'city'])
            ->assertJsonMissingValidationErrors(['description']);
    }

    public function test_the_public_list_has_a_stable_envelope_and_hides_drafts(): void
    {
        $company = Company::factory()->verified()->create();
        Opportunity::factory()->count(16)->published()->for($company)->create();
        $draft = Opportunity::factory()->for($company)->create();

        $this->getJson('/api/v1/opportunities')
            ->assertOk()
            ->assertJsonCount(15, 'data')
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 16)
            ->assertJsonStructure(['data' => [['id', 'title', 'status', 'company' => ['name'], 'skills']], 'links' => ['first', 'last', 'prev', 'next'], 'meta'])
            ->assertJsonMissingPath('data.0.review_note');

        $this->getJson("/api/v1/opportunities/{$draft->id}")->assertForbidden();
        $this->withToken($company->owner->createToken('api')->plainTextToken)
            ->getJson("/api/v1/opportunities/{$draft->id}")->assertOk()->assertJsonPath('data.status', 'draft');
        $this->getJson('/api/v1/opportunities/999999')->assertNotFound();
    }

    public function test_a_suspended_employer_cannot_read_their_drafts(): void
    {
        $company = Company::factory()->verified()->create();
        $draft = Opportunity::factory()->for($company)->create();
        $token = $company->owner->createToken('api')->plainTextToken;
        $company->owner->forceFill(['status' => 'suspended'])->save();

        $this->withToken($token)->getJson("/api/v1/opportunities/{$draft->id}")->assertForbidden();
    }
}
