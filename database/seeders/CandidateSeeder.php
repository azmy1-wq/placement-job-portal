<?php

namespace Database\Seeders;

use App\Models\CandidateEducation;
use App\Models\CandidateExperience;
use App\Models\CandidateProfile;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;

class CandidateSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->admin()->create(['name' => 'Demo Admin', 'email' => 'admin@example.com']);

        $demo = User::factory()->create(['name' => 'Demo Candidate', 'email' => 'candidate@example.com']);
        CandidateProfile::factory()->for($demo)->create();

        CandidateProfile::factory()->count(198)->create();
        CandidateProfile::factory()->for(User::factory()->suspended())->create();

        $skillIds = Skill::query()->orderBy('id')->pluck('id')->all();

        foreach (CandidateProfile::query()->orderBy('id')->get() as $profile) {
            CandidateEducation::factory()->for($profile)->create();
            CandidateExperience::factory()->count(fake()->numberBetween(0, 2))->for($profile)->create();

            $profile->skills()->attach(
                collect(fake()->randomElements($skillIds, fake()->numberBetween(3, 8)))
                    ->mapWithKeys(fn (int $id): array => [$id => ['proficiency' => fake()->numberBetween(1, 5)]])
            );
        }
    }
}
