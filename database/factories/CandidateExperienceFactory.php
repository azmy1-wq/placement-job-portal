<?php

namespace Database\Factories;

use App\Models\CandidateExperience;
use App\Models\CandidateProfile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateExperience>
 */
class CandidateExperienceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $start = fake()->dateTimeBetween('-8 years', '-2 years');

        return [
            'candidate_profile_id' => CandidateProfile::factory(),
            'company_name' => fake()->company(),
            'job_title' => fake()->jobTitle(),
            'start_date' => $start->format('Y-m-d'),
            'end_date' => fake()->boolean(70) ? $start->modify('+1 year')->format('Y-m-d') : null,
            'description' => fake()->sentence(),
        ];
    }
}
