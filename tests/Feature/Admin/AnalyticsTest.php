<?php

namespace Tests\Feature\Admin;

use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->startOfSecond());
        $this->actingAs(User::factory()->admin()->create());
    }

    /**
     * @param  array<string, int>  $history  Status => hours after applying.
     */
    private function application(string $status, array $history = []): Application
    {
        $application = Application::factory()->create(['status' => $status, 'applied_at' => now()->subDays(10)]);

        foreach (['submitted' => 0, ...$history] as $to => $hours) {
            $application->statusHistories()->make(['to_status' => $to])
                ->forceFill(['created_at' => $application->applied_at->addHours($hours)])->save();
        }

        return $application;
    }

    public function test_an_empty_platform_has_no_rates(): void
    {
        $this->get('/admin/analytics')->assertInertia(fn (Assert $page) => $page
            ->component('Admin/Analytics')
            ->has('stages', 8)
            ->where('funnel.5', ['status' => 'hired', 'count' => 0, 'conversion' => null, 'from_previous' => null])
            ->where('activeByCity', [])
            ->where('firstReview', ['average_hours' => null, 'reviewed' => 0, 'waiting' => 0, 'oldest_waiting_at' => null]));
    }

    public function test_the_funnel_keeps_applications_that_were_rejected_later(): void
    {
        $this->application('submitted');
        $this->application('under_review', ['under_review' => 2]);
        $this->application('rejected', ['under_review' => 2, 'shortlisted' => 3, 'rejected' => 4]);
        $this->application('hired', ['under_review' => 2, 'shortlisted' => 3, 'interview' => 4, 'offered' => 5, 'hired' => 6]);

        $this->get('/admin/analytics')->assertInertia(fn (Assert $page) => $page
            ->where('stages.0', ['status' => 'submitted', 'count' => 1])
            ->where('stages.2', ['status' => 'shortlisted', 'count' => 0])
            ->where('funnel', fn ($funnel) => $funnel->pluck('count')->all() === [4, 3, 2, 1, 1, 1])
            ->where('funnel.2.conversion', 50)
            ->where('funnel.2.from_previous', 66.7)
            ->where('funnel.5.conversion', 25));
    }

    public function test_the_first_review_is_the_first_decision_of_the_current_attempt(): void
    {
        $this->application('shortlisted', ['under_review' => 10, 'shortlisted' => 90]);
        $this->application('rejected', ['rejected' => 20]);
        // Reviewed, withdrawn, then sent again: only the second attempt counts.
        $this->application('under_review', ['withdrawn' => -20, 'under_review' => 30])
            ->statusHistories()->make(['to_status' => 'under_review'])
            ->forceFill(['created_at' => now()->subDays(12)])->save();
        $waiting = $this->application('submitted');
        $this->application('withdrawn', ['withdrawn' => 1]);

        $this->get('/admin/analytics')->assertInertia(fn (Assert $page) => $page->where('firstReview', [
            'average_hours' => 20,
            'reviewed' => 3,
            'waiting' => 1,
            'oldest_waiting_at' => $waiting->applied_at->toJSON(),
        ]));
    }

    public function test_only_active_roles_are_grouped(): void
    {
        Opportunity::factory()->published()->count(2)->create(['type' => 'internship', 'city' => 'Riverton']);
        Opportunity::factory()->published()->create(['type' => 'contract', 'city' => null]);
        Opportunity::factory()->expired()->create(['type' => 'contract', 'city' => 'Marlow']);
        Opportunity::factory()->closed()->create(['type' => 'contract', 'city' => 'Marlow']);
        Opportunity::factory()->pendingReview()->create(['type' => 'contract', 'city' => 'Marlow']);

        $this->get('/admin/analytics')->assertInertia(fn (Assert $page) => $page
            ->where('activeByType', [['name' => 'internship', 'count' => 2], ['name' => 'contract', 'count' => 1]])
            ->where('activeByCity', [['name' => 'Riverton', 'count' => 2], ['name' => null, 'count' => 1]]));
    }

    #[DataProvider('adminPages')]
    public function test_the_number_of_queries_does_not_grow_with_the_rows(string $url): void
    {
        $this->addRows(2);
        $few = $this->countQueries($url);

        $this->addRows(10);

        $this->assertSame($few, $this->countQueries($url));
    }

    /**
     * @return array<string, list<string>>
     */
    public static function adminPages(): array
    {
        return [
            'dashboard' => ['/dashboard'],
            'companies' => ['/admin/companies'],
            'opportunities' => ['/admin/opportunities?status=published'],
            'activity log' => ['/admin/activity'],
            'analytics' => ['/admin/analytics'],
        ];
    }

    private function addRows(int $count): void
    {
        foreach (range(1, $count) as $ignored) {
            $opportunity = Opportunity::factory()->published()->for(Company::factory()->verified())->create();
            Application::factory()->for($opportunity)->create();
            (new ActivityLog)->forceFill([
                'user_id' => $opportunity->company->owner_id,
                'action' => 'opportunity.closed',
                'subject_type' => 'opportunity',
                'subject_id' => $opportunity->id,
                'properties' => [],
            ])->save();
        }
    }

    private function countQueries(string $url): int
    {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get($url)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    }
}
