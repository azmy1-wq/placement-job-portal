<?php

namespace Tests\Unit\Services;

use App\Models\CandidateProfile;
use App\Services\ProfileCompleteness;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ProfileCompletenessTest extends TestCase
{
    private const COMPLETE = [
        'headline' => 'PHP developer',
        'bio' => 'Builds web applications.',
        'phone' => '+1-202-555-0100',
        'city' => 'Riverton',
        'skills_exists' => true,
        'educations_exists' => true,
        'experiences_exists' => true,
    ];

    /**
     * @param  array<string, mixed>  $missing
     */
    #[DataProvider('profiles')]
    public function test_the_score_counts_the_finished_steps(array $missing, int $percent): void
    {
        $profile = (new CandidateProfile)->forceFill([...self::COMPLETE, ...$missing]);

        $this->assertSame($percent, (new ProfileCompleteness)->score($profile)['percent']);
    }

    /**
     * @return array<string, array{array<string, mixed>, int}>
     */
    public static function profiles(): array
    {
        return [
            'complete' => [[], 100],
            'education without experience' => [['experiences_exists' => false], 100],
            'experience without education' => [['educations_exists' => false], 100],
            'no background' => [['educations_exists' => false, 'experiences_exists' => false], 83],
            'blank text does not count' => [['bio' => '   '], 83],
            'half' => [['headline' => null, 'phone' => null, 'skills_exists' => false], 50],
        ];
    }

    public function test_no_profile_scores_zero(): void
    {
        $score = (new ProfileCompleteness)->score(null);

        $this->assertSame(0, $score['percent']);
        $this->assertSame(['headline', 'bio', 'phone', 'city', 'skills', 'background'], array_column($score['steps'], 'key'));
        $this->assertNotContains(true, array_column($score['steps'], 'done'));
    }
}
