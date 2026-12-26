<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use App\Models\CandidateProfile;
use App\Models\Opportunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Application>
 */
class ApplicationFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'candidate_profile_id' => CandidateProfile::factory(),
            'opportunity_id' => Opportunity::factory()->published(),
            'status' => ApplicationStatus::Submitted,
            'cover_letter' => fake()->paragraph(),
            'resume_path' => null,
            'applied_at' => now(),
        ];
    }
}
