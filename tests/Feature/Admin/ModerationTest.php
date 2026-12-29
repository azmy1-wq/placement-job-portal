<?php

namespace Tests\Feature\Admin;

use App\Enums\OpportunityStatus;
use App\Enums\VerificationStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use LogicException;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->actingAs($this->admin);
    }

    /**
     * @return list<string>
     */
    private function loggedActions(): array
    {
        return ActivityLog::query()->orderBy('id')->get()->map(fn (ActivityLog $log): string => $log->action->value)->all();
    }

    public function test_an_admin_verifies_a_company(): void
    {
        $company = Company::factory()->create();

        $this->patch("/admin/companies/{$company->id}/verify")->assertSessionHas('success');
        $this->patch("/admin/companies/{$company->id}/verify")->assertSessionHas('error');

        $company->refresh();
        $this->assertTrue($company->isVerified());
        $this->assertSame($this->admin->id, $company->verified_by);
        $this->assertNotNull($company->verified_at);

        $log = ActivityLog::query()->sole();
        $this->assertSame($this->admin->id, $log->user_id);
        $this->assertEquals(['name' => $company->name, 'from' => 'pending', 'to' => 'verified'], $log->properties);
    }

    public function test_rejecting_a_company_needs_a_reason(): void
    {
        $company = Company::factory()->create();

        $this->patch("/admin/companies/{$company->id}/reject")->assertSessionHasErrors('reason');
        $this->assertDatabaseEmpty('activity_logs');

        $this->patch("/admin/companies/{$company->id}/reject", ['reason' => 'No such business'])->assertSessionHas('success');

        $this->assertSame(VerificationStatus::Rejected, $company->refresh()->verification_status);
        $this->assertSame('No such business', ActivityLog::query()->sole()->properties['reason']);
    }

    public function test_a_removed_opportunity_is_hidden_and_frozen(): void
    {
        $opportunity = Opportunity::factory()->published()->for(Company::factory()->verified())->create();
        Application::factory()->for($opportunity)->create();

        $this->patch("/admin/opportunities/{$opportunity->id}/remove", ['reason' => 'Scam'])->assertSessionHas('success');
        $this->patch("/admin/opportunities/{$opportunity->id}/remove", ['reason' => 'Scam'])->assertSessionHas('error');

        $this->assertSame(OpportunityStatus::Removed, $opportunity->refresh()->status);
        $this->assertDatabaseCount('applications', 1);
        $this->assertSame(['opportunity.removed'], $this->loggedActions());

        $this->actingAs($opportunity->company->owner)->patch("/employer/opportunities/{$opportunity->id}/close")->assertForbidden();
    }

    public function test_publishing_and_closing_are_logged_once(): void
    {
        $opportunity = Opportunity::factory()->for(Company::factory()->verified())->create();
        $this->actingAs($opportunity->company->owner);

        foreach (['publish', 'publish', 'close', 'close'] as $action) {
            $this->patch("/employer/opportunities/{$opportunity->id}/{$action}");
        }

        $this->assertSame(['opportunity.published', 'opportunity.closed'], $this->loggedActions());
        $this->assertSame([$opportunity->company->owner_id], ActivityLog::query()->distinct()->pluck('user_id')->all());
    }

    public function test_employers_cannot_moderate(): void
    {
        $opportunity = Opportunity::factory()->published()->create();
        $this->actingAs($opportunity->company->owner);

        $this->patch("/admin/companies/{$opportunity->company_id}/verify")->assertForbidden();
        $this->patch("/admin/companies/{$opportunity->company_id}/reject", ['reason' => 'x'])->assertForbidden();
        $this->patch("/admin/opportunities/{$opportunity->id}/remove", ['reason' => 'x'])->assertForbidden();
        $this->assertDatabaseEmpty('activity_logs');
    }

    public function test_a_log_entry_cannot_be_changed_or_deleted(): void
    {
        $this->patch('/admin/companies/'.Company::factory()->create()->id.'/verify');
        $log = ActivityLog::query()->sole();

        foreach ([fn () => $log->forceFill(['action' => 'company.rejected'])->save(), fn () => $log->delete()] as $change) {
            try {
                $change();
                $this->fail('The entry was changed.');
            } catch (LogicException) {
                $this->assertSame(['company.verified'], $this->loggedActions());
            }
        }
    }

    public function test_the_admin_pages_list_what_needs_attention(): void
    {
        Company::factory()->verified()->create();
        $pending = Company::factory()->create();
        Opportunity::factory()->for($pending)->create();
        $removed = Opportunity::factory()->removed()->for($pending)->create();
        $this->patch("/admin/companies/{$pending->id}/verify");
        $waiting = Company::factory()->create();

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('pendingCompanies', 1));
        $this->get('/admin/companies')->assertInertia(fn (Assert $page) => $page
            ->where('companies.data.0.id', $waiting->id)
            ->missing('companies.data.0.owner_id'));
        $this->get('/admin/opportunities')->assertInertia(fn (Assert $page) => $page
            ->has('opportunities.data', 1)
            ->where('opportunities.data.0.id', $removed->id));
        $this->get('/admin/activity?action=company.verified')->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.user.name', $this->admin->name));
        $this->get('/admin/activity?action=company.rejected')->assertInertia(fn (Assert $page) => $page->has('entries.data', 0));
        $this->get('/admin/activity?action[]=x')->assertInertia(fn (Assert $page) => $page->has('entries.data', 1));
    }
}
