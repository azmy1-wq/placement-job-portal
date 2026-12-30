<?php

namespace App\Services;

use App\Models\CandidateProfile;

class ProfileCompleteness
{
    /**
     * Needs the skills, educations and experiences "exists" flags on the profile. It runs no query itself.
     *
     * The resume is not a step yet, because it is sent with each application and not kept on the profile.
     *
     * @return array{percent: int, steps: list<array{key: string, done: bool}>}
     */
    public function score(?CandidateProfile $profile): array
    {
        $steps = [
            'headline' => filled($profile?->headline),
            'bio' => filled($profile?->bio),
            'phone' => filled($profile?->phone),
            'city' => filled($profile?->city),
            'skills' => (bool) $profile?->skills_exists,
            // Either one counts, so a first-time job seeker can still reach 100%.
            'background' => $profile?->educations_exists || $profile?->experiences_exists,
        ];

        return [
            'percent' => (int) round(count(array_filter($steps)) / count($steps) * 100),
            'steps' => array_map(
                fn (string $key, bool $done): array => ['key' => $key, 'done' => $done],
                array_keys($steps),
                $steps,
            ),
        ];
    }
}
