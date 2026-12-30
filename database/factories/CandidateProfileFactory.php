<?php

namespace Database\Factories;

use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CandidateProfile>
 */
class CandidateProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'headline' => fake()->jobTitle(),
            'bio' => fake()->paragraph(),
            'phone' => fake()->numerify('+1-202-555-01##'),
            'city' => fake()->randomElement(['Springfield', 'Riverton', 'Lakeside', 'Hillview', 'Marlow']),
            'years_experience' => fake()->numberBetween(0, 15),
            'resume_path' => null,
            'is_searchable' => fake()->boolean(60),
        ];
    }
}
