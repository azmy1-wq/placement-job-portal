<?php

namespace Tests\Feature;

use App\Models\Opportunity;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PublicOpportunityTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_only_see_active_opportunities(): void
    {
        $active = Opportunity::factory()->published()->create();
        $hidden = [
            Opportunity::factory()->create(),
            Opportunity::factory()->closed()->create(),
            Opportunity::factory()->removed()->create(),
            Opportunity::factory()->expired()->create(),
        ];

        $this->get('/opportunities')->assertInertia(fn (Assert $page) => $page
            ->has('opportunities.data', 1)
            ->where('opportunities.data.0.id', $active->id));

        $this->get("/opportunities/{$active->slug}")->assertOk();

        foreach ($hidden as $opportunity) {
            $this->get("/opportunities/{$opportunity->slug}")->assertForbidden();
        }
    }
}
