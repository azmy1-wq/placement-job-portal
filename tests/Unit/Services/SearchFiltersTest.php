<?php

namespace Tests\Unit\Services;

use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Services\CandidateSearch;
use App\Services\OpportunitySearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchFiltersTest extends TestCase
{
    private const NONE = ['q' => null, 'work_mode' => null, 'type' => null, 'city' => null];

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, mixed>  $expected
     */
    #[DataProvider('opportunityQueries')]
    public function test_opportunity_filters_are_cleaned(array $query, array $expected): void
    {
        $this->assertSame([...self::NONE, ...$expected], (new OpportunitySearch)->filters($query));
    }

    /**
     * @return array<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function opportunityQueries(): array
    {
        return [
            'nothing' => [[], []],
            'valid' => [
                ['q' => ' php ', 'work_mode' => 'remote', 'type' => 'full_time', 'city' => 'Riverton'],
                ['q' => 'php', 'work_mode' => WorkMode::Remote, 'type' => OpportunityType::FullTime, 'city' => 'Riverton'],
            ],
            'unknown values' => [['work_mode' => 'moon', 'type' => 'gig', 'status' => 'draft'], []],
            'arrays instead of text' => [['q' => ['x'], 'work_mode' => ['remote'], 'city' => ['y']], []],
            'blank text' => [['q' => '   ', 'city' => ''], []],
            'long text is cut' => [['q' => str_repeat('a', 150)], ['q' => str_repeat('a', 100)]],
        ];
    }

    /**
     * @param  list<string>  $words
     */
    #[DataProvider('candidateSearches')]
    public function test_candidate_keywords_are_split_into_safe_words(string $search, array $words): void
    {
        $this->assertSame($words, (new CandidateSearch)->words($search));
    }

    /**
     * @return array<string, array{string, list<string>}>
     */
    public static function candidateSearches(): array
    {
        return [
            'blank' => ['  ', []],
            'lower case and unique' => ['PHP php Laravel', ['php', 'laravel']],
            'operators and wildcards are removed' => ['+php -java* "vue" 100%_', ['php', 'java', 'vue', '100']],
            'stop words are ignored' => ['developer with the react', ['developer', 'react']],
            'accents are kept' => ['Développeur', ['développeur']],
            'eight words at most' => ['a1 b2 c3 d4 e5 f6 g7 h8 i9', ['a1', 'b2', 'c3', 'd4', 'e5', 'f6', 'g7', 'h8']],
        ];
    }
}
