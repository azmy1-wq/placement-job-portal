<?php

namespace Database\Factories;

use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Company>
 */
class CompanyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();
        $slug = Str::slug($name).'-'.fake()->unique()->bothify('??####');

        return [
            'owner_id' => User::factory()->employer(),
            'name' => $name,
            'slug' => $slug,
            'industry' => fake()->randomElement(['Software', 'Education', 'Health', 'Retail', 'Energy']),
            'website' => 'https://'.Str::slug($name).'.example.com',
            'city' => fake()->randomElement(['Springfield', 'Riverton', 'Lakeside', 'Hillview', 'Marlow']),
            'description' => fake()->paragraph(),
            'verification_status' => VerificationStatus::Pending,
        ];
    }

    public function verified(): static
    {
        return $this->state([
            'verification_status' => VerificationStatus::Verified,
            'verified_at' => now(),
        ]);
    }

    public function rejected(): static
    {
        return $this->state(['verification_status' => VerificationStatus::Rejected]);
    }
}
