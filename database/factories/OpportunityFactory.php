<?php

namespace Database\Factories;

use App\Enums\OpportunityStatus;
use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\Opportunity;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Opportunity>
 */
class OpportunityFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $title = fake()->jobTitle();
        $workMode = fake()->randomElement(WorkMode::cases());
        $salary = fake()->numberBetween(20, 60) * 1000;

        return [
            'company_id' => Company::factory(),
            'posted_by' => fn (array $attributes) => Company::query()->find($attributes['company_id'])->owner_id,
            'title' => $title,
            'slug' => Str::slug($title).'-'.fake()->unique()->bothify('??####'),
            'description' => fake()->paragraphs(3, true),
            'type' => fake()->randomElement(OpportunityType::cases()),
            'work_mode' => $workMode,
            'city' => $workMode === WorkMode::Remote ? null : fake()->randomElement(['Springfield', 'Riverton', 'Lakeside', 'Hillview', 'Marlow']),
            'min_years_experience' => fake()->numberBetween(0, 8),
            'salary_min' => $salary,
            'salary_max' => $salary + 10000,
            'currency' => 'USD',
            'status' => OpportunityStatus::Draft,
            'published_at' => null,
            'deadline_at' => null,
        ];
    }

    public function pendingReview(): static
    {
        return $this->state(['status' => OpportunityStatus::PendingReview, 'submitted_at' => now()->subDay()]);
    }

    public function rejected(): static
    {
        return $this->pendingReview()->state([
            'status' => OpportunityStatus::Rejected,
            'review_note' => 'Add the main tasks and the required skills.',
        ]);
    }

    public function published(): static
    {
        return $this->state(['status' => OpportunityStatus::Published, 'published_at' => now()->subDays(30)]);
    }

    public function closed(): static
    {
        return $this->published()->state(['status' => OpportunityStatus::Closed]);
    }

    public function removed(): static
    {
        return $this->published()->state(['status' => OpportunityStatus::Removed]);
    }

    public function expired(): static
    {
        return $this->published()->state(['deadline_at' => now()->subDay()]);
    }
}
