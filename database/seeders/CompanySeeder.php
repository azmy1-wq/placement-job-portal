<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

class CompanySeeder extends Seeder
{
    /**
     * 24 verified, 4 pending and 2 rejected companies. The two demo employers let you
     * check by hand that one cannot edit the other's opportunities.
     */
    public function run(): void
    {
        $admin = User::query()->where('email', 'admin@example.com')->firstOrFail();

        foreach (['employer@example.com' => 'Demo Employer A', 'employer-b@example.com' => 'Demo Employer B'] as $email => $name) {
            Company::factory()
                ->verified()
                ->for(User::factory()->employer()->state(['name' => $name, 'email' => $email]), 'owner')
                ->create(['verified_by' => $admin->id]);
        }

        Company::factory()->count(22)->verified()->create(['verified_by' => $admin->id]);
        Company::factory()->count(4)->create();
        Company::factory()->count(2)->rejected()->create();
    }
}
