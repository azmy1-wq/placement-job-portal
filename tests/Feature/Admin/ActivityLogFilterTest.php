<?php

namespace Tests\Feature\Admin;

use App\Enums\ActivityAction;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ActivityLogFilterTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['', 2])]
    #[TestWith(['user=first', 1])]
    #[TestWith(['from=2026-12-02', 1])]
    #[TestWith(['to=2026-12-01', 1])]
    #[TestWith(['from=2026-12-01&to=2026-12-02', 2])]
    #[TestWith(['from=not-a-date', 2])]
    #[TestWith(['action=user.suspended', 1])]
    public function test_the_log_is_filtered(string $query, int $expected): void
    {
        $first = User::factory()->admin()->create(['email' => 'first@example.com']);
        $second = User::factory()->admin()->create(['email' => 'second@example.com']);

        $this->travelTo('2026-12-01 23:30:00');
        app(ActivityLogger::class)->record(ActivityAction::UserSuspended, $second, $first);
        $this->travelTo('2026-12-02 08:00:00');
        app(ActivityLogger::class)->record(ActivityAction::UserReactivated, $first, $second);

        $this->actingAs($first)->get("/admin/activity?{$query}")->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('entries.data', $expected));
    }
}
