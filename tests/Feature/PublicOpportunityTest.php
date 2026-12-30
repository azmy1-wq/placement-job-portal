<?php

namespace Tests\Feature;

use App\Models\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicOpportunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_only_has_active_opportunities_and_drafts_stay_private(): void
    {
        $active = Opportunity::factory()->published()->create();
        $private = [Opportunity::factory()->create(), Opportunity::factory()->removed()->create()];
        $ended = [Opportunity::factory()->closed()->create(), Opportunity::factory()->expired()->create()];

        $this->get('/opportunities')->assertInertia(fn (Assert $page) => $page
            ->has('opportunities.data', 1)
            ->where('opportunities.data.0.id', $active->id));

        $this->get("/opportunities/{$active->slug}")->assertOk();

        foreach ($private as $opportunity) {
            $this->get("/opportunities/{$opportunity->slug}")->assertForbidden();
        }

        foreach ($ended as $opportunity) {
            $this->get("/opportunities/{$opportunity->slug}")
                ->assertInertia(fn (Assert $page) => $page->where('apply.state', 'closed'));
        }
    }
}
