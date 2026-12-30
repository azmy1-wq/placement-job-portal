<?php

namespace Database\Seeders;

use App\Enums\VerificationStatus;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class OpportunitySeeder extends Seeder
{
    public function run(): void
    {
        $verified = Company::query()->where('verification_status', VerificationStatus::Verified)->orderBy('id')->get();
        $unverified = Company::query()->where('verification_status', '!=', VerificationStatus::Verified)->orderBy('id')->get();

        // 24 companies with 4 each, 18 not published yet (11 drafts, 6 waiting for review, 1 rejected), and one draft per unverified company: 120 in total.
        foreach ($verified as $index => $company) {
            $this->create($company, 'published', ['deadline_at' => now()->addDays(fake()->numberBetween(3, 60))->startOfHour()]);
            $this->create($company, 'published');
            $this->create($company, 'closed');
            $this->create($company, $index < 4 ? 'removed' : 'published', $index >= 20 ? ['deadline_at' => now()->addHours(36)->startOfHour()] : []);

            if ($index < 18) {
                $state = match (true) {
                    $index === 1 => 'rejected',
                    $index >= 2 && $index <= 7 => 'pendingReview',
                    default => null,
                };
                $this->create($company, $state, $index === 0 ? ['title' => str_repeat('Very long job title ', 7)] : []);
            }
        }

        foreach ($unverified as $company) {
            $this->create($company, null);
        }

        $this->attachSkills(Opportunity::query()->orderBy('id')->get());
    }

    /**
     * @param  'pendingReview'|'rejected'|'published'|'closed'|'removed'|null  $state  Null creates a draft.
     * @param  array<string, mixed>  $attributes
     */
    private function create(Company $company, ?string $state, array $attributes = []): void
    {
        $factory = Opportunity::factory()->for($company);

        ($state === null ? $factory : $factory->{$state}())
            ->create(['posted_by' => $company->owner_id, ...$attributes]);
    }

    /**
     * @param  Collection<int, Opportunity>  $opportunities
     */
    private function attachSkills(Collection $opportunities): void
    {
        $skillIds = Skill::query()->orderBy('id')->pluck('id')->all();

        foreach ($opportunities as $opportunity) {
            $opportunity->skills()->attach(
                collect(fake()->randomElements($skillIds, fake()->numberBetween(2, 5)))
                    ->mapWithKeys(fn (int $id): array => [$id => ['is_required' => fake()->boolean(70)]])
            );
        }
    }
}
