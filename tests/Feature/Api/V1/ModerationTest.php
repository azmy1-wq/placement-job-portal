<?php

namespace Tests\Feature\Api\V1;

use App\Enums\ActivityAction;
use App\Enums\OpportunityStatus;
use App\Models\ActivityLog;
use App\Models\CandidateProfile;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private Opportunity $opportunity;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        $this->opportunity = Opportunity::factory()->pendingReview()->for(Company::factory()->verified())->create();
        $this->url = "/api/v1/admin/opportunities/{$this->opportunity->id}";
    }

    public function test_people_who_are_not_admins_cannot_moderate(): void
    {
        $this->patchJson("{$this->url}/approve")->assertUnauthorized();

        foreach ([$this->opportunity->company->owner, CandidateProfile::factory()->create()->user] as $user) {
            $this->actingAs($user, 'sanctum');
            $this->patchJson("{$this->url}/approve")->assertForbidden();
            $this->patchJson("{$this->url}/reject", ['reason' => 'x'])->assertForbidden();
        }

        $this->assertSame(OpportunityStatus::PendingReview, $this->opportunity->refresh()->status);
        $this->assertDatabaseEmpty('activity_logs');
    }

    public function test_an_approval_is_logged_once_with_its_author(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin, 'sanctum');

        $this->patchJson("{$this->url}/approve")->assertOk()->assertJsonPath('data.status', 'published');
        $this->patchJson("{$this->url}/approve")->assertConflict();

        $log = ActivityLog::query()->sole();
        $this->assertSame(ActivityAction::OpportunityApproved, $log->action);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(['opportunity', $this->opportunity->id], [$log->subject_type, $log->subject_id]);
    }

    public function test_a_rejection_needs_a_reason_and_logs_it(): void
    {
        $this->actingAs(User::factory()->admin()->create(), 'sanctum');

        $this->patchJson("{$this->url}/reject")->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->assertDatabaseEmpty('activity_logs');

        $this->patchJson("{$this->url}/reject", ['reason' => 'No tasks listed'])->assertOk()->assertJsonPath('data.status', 'rejected');
        $this->assertSame('No tasks listed', ActivityLog::query()->sole()->properties['reason']);
    }
}
