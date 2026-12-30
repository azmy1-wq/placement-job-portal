<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_database_refuses_a_duplicate_application(): void
    {
        $application = Application::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);

        Application::factory()->create($application->only(['candidate_profile_id', 'opportunity_id']));
    }

    public function test_the_database_refuses_an_unknown_status(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->markTestSkipped('The CHECK constraints are only created on MySQL.');
        }

        $opportunity = Opportunity::factory()->create();

        $this->expectException(QueryException::class);

        DB::table('opportunities')->where('id', $opportunity->id)->update(['status' => 'unknown']);
    }

    public function test_sensitive_columns_are_not_mass_assignable(): void
    {
        foreach ([[User::class, 'role'], [Company::class, 'owner_id'], [Opportunity::class, 'company_id'], [Application::class, 'status']] as [$model, $column]) {
            try {
                new $model([$column => 'x']);
                $this->fail("{$model}::{$column} is mass assignable.");
            } catch (MassAssignmentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function test_the_seeded_history_matches_each_application(): void
    {
        $this->seed(DatabaseSeeder::class);

        $applications = Application::query()->with(['statusHistories' => fn ($query) => $query->orderBy('id')])->get();

        $this->assertGreaterThan(400, $applications->count());
        $this->assertTrue($applications->every(
            fn (Application $application): bool => $application->statusHistories->last()->to_status === $application->status
        ));
    }
}
