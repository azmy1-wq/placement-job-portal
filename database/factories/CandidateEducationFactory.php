<?php

namespace Database\Factories;

use App\Models\CandidateEducation;
use App\Models\CandidateProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateEducation>
 */
class CandidateEducationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->numberBetween(2008, 2022);

        return [
            'candidate_profile_id' => CandidateProfile::factory(),
            'institution' => fake()->lastName().' University',
            'degree' => fake()->randomElement(['Bachelor', 'Master', 'Diploma']),
            'field_of_study' => fake()->randomElement(['Computer Science', 'Design', 'Business', 'Statistics']),
            'start_year' => $start,
            'end_year' => $start + 3,
        ];
    }
}
