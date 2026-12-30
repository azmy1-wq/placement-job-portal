<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CompanyPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_sees_a_verified_company_and_its_open_offers_only(): void
    {
        $company = Company::factory()->verified()->create();
        $open = Opportunity::factory()->published()->for($company)->create();
        Opportunity::factory()->for($company)->create();

        $this->get("/companies/{$company->slug}")->assertOk()->assertDontSee($company->owner->email)
            ->assertInertia(fn (Assert $page) => $page
                ->component('Companies/Show')
                ->has('opportunities.data', 1)
                ->where('opportunities.data.0.title', $open->title));
    }

    public function test_an_unverified_company_is_visible_to_its_owner_and_admins_only(): void
    {
        $company = Company::factory()->create();

        $this->get("/companies/{$company->slug}")->assertForbidden();
        $this->actingAs(User::factory()->create())->get("/companies/{$company->slug}")->assertForbidden();
        $this->actingAs($company->owner)->get("/companies/{$company->slug}")->assertOk();
        $this->actingAs(User::factory()->admin()->create())->get("/companies/{$company->slug}")->assertOk();
    }
}
