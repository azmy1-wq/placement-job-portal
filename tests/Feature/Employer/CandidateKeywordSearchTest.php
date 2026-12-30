<?php

namespace Tests\Feature\Employer;

use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Services\CandidateSearch;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

/**
 * Not RefreshDatabase: MySQL adds rows to a full-text index on commit, so a test that never commits finds nothing.
 */
class CandidateKeywordSearchTest extends TestCase
{
    use DatabaseMigrations;

    public function test_keyword_search(): void
    {
        $create = fn (string $headline, string $bio): CandidateProfile => CandidateProfile::factory()
            ->create(['is_searchable' => true, 'headline' => $headline, 'bio' => $bio]);

        $byHeadline = $create('Senior Laravel developer', 'Ten years on the web.');
        $byBio = $create('Engineer', 'I teach Laravel, and a bit of QA.');
        $bySkill = $create('Backend engineer', 'Quiet and precise.');
        $bySkill->skills()->attach(Skill::factory()->create(['name' => 'Laravel']), ['proficiency' => 3]);
        $go = $create('Go developer', 'Gophers.');
        $go->skills()->attach(Skill::factory()->create(['name' => 'Google Cloud']), ['proficiency' => 3]);
        CandidateProfile::factory()->create(['is_searchable' => false, 'headline' => 'Laravel ghost']);

        $cases = [
            'laravel' => [$byHeadline, $byBio, $bySkill],
            'every word, in any field' => ['q' => 'backend laravel', 'finds' => [$bySkill]],
            'LARA dev' => [$byHeadline],
            'qa' => [$byBio],
            'go' => [$go],
            'the web' => [$byHeadline],
            'with the' => [$byHeadline, $byBio, $bySkill, $go],
            '+laravel -developer*' => [$byHeadline],
            '100% "' => [],
            '%' => [$byHeadline, $byBio, $bySkill, $go],
            'aravel' => [],
        ];

        foreach ($cases as $query => $case) {
            $expected = $case['finds'] ?? $case;
            $found = app(CandidateSearch::class)
                ->paginate(['q' => $case['q'] ?? $query, 'city' => null, 'min_experience' => null, 'skills' => []]);

            $this->assertEqualsCanonicalizing(collect($expected)->pluck('id')->all(), $found->pluck('id')->all(), "Search: {$query}");
        }
    }
}
