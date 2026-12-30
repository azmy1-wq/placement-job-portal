<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class OpportunitySearchTest extends TestCase
{
    use RefreshDatabase;

    private function assertFinds(string $query, Opportunity ...$expected): void
    {
        $ids = collect($expected)->pluck('id')->sort()->values()->all();

        $this->get("/opportunities?{$query}")->assertInertia(fn (Assert $page) => $page
            ->where('opportunities.data', fn ($found) => $found->pluck('id')->sort()->values()->all() === $ids));
    }

    public function test_search_matches_the_title_the_company_and_the_skills(): void
    {
        $byTitle = Opportunity::factory()->published()->create(['title' => 'Junior Laravel developer']);
        $byCompany = Opportunity::factory()->published()->for(Company::factory()->create(['name' => 'Laravel Labs']))->create(['title' => 'Designer']);
        $bySkill = Opportunity::factory()->published()->create(['title' => 'Web engineer']);
        $bySkill->skills()->attach(Skill::factory()->create(['name' => 'Laravel']), ['is_required' => true]);
        Opportunity::factory()->published()->create(['title' => 'Accountant']);
        Opportunity::factory()->create(['title' => 'Laravel draft']);

        $this->assertFinds('q=laravel', $byTitle, $byCompany, $bySkill);
        $this->assertFinds('q=developer+laravel', $byTitle);
    }

    public function test_wildcards_in_the_search_are_plain_characters(): void
    {
        $percent = Opportunity::factory()->published()->create(['title' => '100% remote writer']);
        Opportunity::factory()->published()->create(['title' => 'Writer']);

        $this->assertFinds('q=%25', $percent);
        $this->assertFinds('q=_');
        $this->assertFinds('q=!');
    }

    public function test_filters_can_be_combined(): void
    {
        $match = ['type' => 'internship', 'work_mode' => 'hybrid', 'city' => 'Riverton'];
        $expected = Opportunity::factory()->published()->create($match);
        Opportunity::factory()->published()->create([...$match, 'type' => 'contract']);
        Opportunity::factory()->published()->create([...$match, 'work_mode' => 'on_site']);
        Opportunity::factory()->published()->create([...$match, 'city' => 'Marlow']);

        $this->assertFinds('type=internship&work_mode=hybrid&city=Riverton', $expected);
        $this->get('/opportunities?type=internship')->assertInertia(fn (Assert $page) => $page
            ->where('filters', ['q' => null, 'work_mode' => null, 'type' => 'internship', 'city' => null])
            ->where('options.cities', ['Marlow', 'Riverton']));
    }

    #[DataProvider('invalidFilters')]
    public function test_invalid_filters_are_ignored(string $query): void
    {
        $this->assertFinds($query, Opportunity::factory()->published()->create());
    }

    /**
     * @return array<string, list<string>>
     */
    public static function invalidFilters(): array
    {
        return [
            'unknown values' => ['type=wizard&work_mode=moon'],
            'arrays' => ['q[]=a&type[]=internship&city[]=x&work_mode[]=remote'],
            'blank' => ['q=+&city='],
        ];
    }

    public function test_page_links_keep_the_filters_and_a_page_past_the_end_goes_to_the_last_one(): void
    {
        Opportunity::factory()->count(13)->published()->create(['type' => 'internship', 'city' => 'Riverton']);

        $this->get('/opportunities?type=internship&city=Riverton')->assertInertia(fn (Assert $page) => $page
            ->has('opportunities.data', 12)
            ->where('opportunities.meta.total', 13)
            ->where('opportunities.links.next', fn (string $url) => str_ends_with($url, '?type=internship&city=Riverton&page=2')));

        $this->get('/opportunities?type=internship&page=9')
            ->assertRedirect(url('/opportunities?type=internship&page=2'));
    }
}
