<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Every record is generated. Emails and websites use reserved example domains.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The sample data must never be loaded in production.');
        }

        // A fixed seed makes every run produce the same people, companies and offers.
        fake()->seed(2026);

        $this->call([
            SkillSeeder::class,
            CandidateSeeder::class,
            CompanySeeder::class,
            OpportunitySeeder::class,
            ApplicationSeeder::class,
        ]);
    }
}
