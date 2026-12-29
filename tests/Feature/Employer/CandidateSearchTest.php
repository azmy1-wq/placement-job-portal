<?php

namespace Tests\Feature\Employer;

use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class CandidateSearchTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(Company::factory()->verified()->create()->owner);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function candidate(array $attributes = [], Skill ...$skills): CandidateProfile
    {
        $profile = CandidateProfile::factory()->create(['is_searchable' => true, ...$attributes]);
        $profile->skills()->attach(collect($skills)->pluck('id'), ['proficiency' => 3]);

        return $profile;
    }

    private function assertFinds(string $query, CandidateProfile ...$expected): void
    {
        $ids = collect($expected)->pluck('id')->sort()->values()->all();

        $this->get("/employer/candidates?{$query}")->assertInertia(fn (Assert $page) => $page
            ->component('Employer/Candidates/Index')
            ->where('candidates.data', fn ($found) => $found->pluck('id')->sort()->values()->all() === $ids));
    }

    public function test_only_active_candidates_who_opted_in_are_found(): void
    {
        $visible = $this->candidate(['city' => 'Riverton']);
        $this->candidate(['is_searchable' => false, 'city' => 'Marlow']);
        $this->candidate(['user_id' => User::factory()->suspended()]);
        $this->candidate(['user_id' => User::factory()->unverified()]);

        $this->assertFinds('', $visible);
        $this->get('/employer/candidates')->assertInertia(fn (Assert $page) => $page->where('options.cities', ['Riverton']));
    }

    public function test_filters_can_be_combined(): void
    {
        [$php, $vue] = Skill::factory()->count(2)->create();
        $match = ['city' => 'Riverton', 'years_experience' => 5];
        $expected = $this->candidate($match, $php, $vue);
        $this->candidate([...$match, 'city' => 'Marlow'], $php, $vue);
        $this->candidate([...$match, 'years_experience' => 4], $php, $vue);
        $this->candidate($match, $php);

        $this->assertFinds("city=Riverton&min_experience=5&skills[]={$php->id}&skills[]={$vue->id}", $expected);
    }

    public function test_invalid_filters_are_ignored(): void
    {
        $candidate = $this->candidate();

        $this->assertFinds('q[]=x&city[]=x&min_experience=lots&skills[]=999&skills[]=x&skills[][a]=1', $candidate);
        $this->assertFinds('min_experience=-1&skills=abc', $candidate);
        $this->get('/employer/candidates?page=9999')->assertRedirect('/employer/candidates?page=1');
    }

    public function test_contact_details_are_not_shared(): void
    {
        $candidate = $this->candidate(['phone' => '+1-202-555-0199']);

        $this->get('/employer/candidates')
            ->assertInertia(fn (Assert $page) => $page
                ->where('candidates.data.0', fn ($data) => collect($data)->keys()->all() === [
                    'id', 'name', 'headline', 'bio', 'city', 'years_experience', 'skills',
                ]))
            ->assertDontSee($candidate->user->email)
            ->assertDontSee('555-0199');
    }

    public function test_the_page_links_keep_the_filters(): void
    {
        $skill = Skill::factory()->create();
        CandidateProfile::factory()->count(13)->hasAttached($skill, ['proficiency' => 3])
            ->create(['is_searchable' => true, 'city' => 'Marlow']);

        $this->get("/employer/candidates?city=Marlow&skills[]={$skill->id}")->assertInertia(fn (Assert $page) => $page
            ->has('candidates.data', 12)
            ->where('candidates.meta.total', 13)
            ->where('candidates.links.next', fn (string $url) => str_contains($url, 'city=Marlow') && str_contains(urldecode($url), "skills[0]={$skill->id}")));
        $this->get("/employer/candidates?city=Marlow&skills[0]={$skill->id}&page=2")
            ->assertInertia(fn (Assert $page) => $page->has('candidates.data', 1));
    }

    public function test_the_number_of_queries_does_not_grow_with_the_results(): void
    {
        $count = function (): int {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get('/employer/candidates')->assertOk();

            return count(DB::getQueryLog());
        };

        $skills = Skill::factory()->count(3)->create();
        $this->candidate([], ...$skills);
        $count(); // The first request also loads the employer's company, which is then kept.
        $one = $count();

        for ($i = 0; $i < 8; $i++) {
            $this->candidate([], ...$skills);
        }

        $this->assertSame($one, $count());
    }

    public function test_an_unverified_company_cannot_search(): void
    {
        foreach ([Company::factory()->create()->owner, User::factory()->employer()->create()] as $employer) {
            $this->actingAs($employer)->get('/employer/candidates')
                ->assertRedirect('/employer/company')
                ->assertSessionHas('error');
        }
    }
}
