<?php

namespace Tests\Feature\Admin;

use App\Enums\OpportunityStatus;
use App\Enums\VerificationStatus;
use App\Models\ActivityLog;
use App\Models\Application;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\Skill;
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

    public function test_submitting_and_closing_are_logged_once(): void
    {
        $opportunity = Opportunity::factory()->for(Company::factory()->verified())->create();
        $this->actingAs($opportunity->company->owner);

        $this->patch("/employer/opportunities/{$opportunity->id}/submit")->assertSessionHas('success');
        $this->patch("/employer/opportunities/{$opportunity->id}/submit")->assertSessionHas('error');
        $opportunity->forceFill(['status' => 'published'])->save();
        $this->patch("/employer/opportunities/{$opportunity->id}/close")->assertSessionHas('success');
        $this->patch("/employer/opportunities/{$opportunity->id}/close")->assertSessionHas('error');

        $this->assertSame(['opportunity.submitted', 'opportunity.closed'], $this->loggedActions());
        $this->assertSame([$opportunity->company->owner_id], ActivityLog::query()->distinct()->pluck('user_id')->all());
    }

    public function test_an_approved_opportunity_goes_online(): void
    {
        $opportunity = Opportunity::factory()->pendingReview()->for(Company::factory()->verified())->create();
        $this->get('/opportunities')->assertInertia(fn (Assert $page) => $page->has('opportunities.data', 0));

        $this->patch("/admin/opportunities/{$opportunity->id}/approve")->assertSessionHas('success');
        $this->patch("/admin/opportunities/{$opportunity->id}/approve")->assertSessionHas('error');
        $this->patch("/admin/opportunities/{$opportunity->id}/reject", ['reason' => 'Late'])->assertSessionHas('error');

        $this->assertSame(OpportunityStatus::Published, $opportunity->refresh()->status);
        $this->assertNotNull($opportunity->published_at);
        $this->assertSame(['opportunity.approved'], $this->loggedActions());
        $this->get('/opportunities')->assertInertia(fn (Assert $page) => $page->has('opportunities.data', 1));
    }

    public function test_an_approval_needs_a_verified_company_and_an_open_deadline(): void
    {
        $unverified = Opportunity::factory()->pendingReview()->create();
        $expired = Opportunity::factory()->pendingReview()->for(Company::factory()->verified())->create(['deadline_at' => now()->subHour()]);

        foreach ([$unverified, $expired] as $opportunity) {
            $this->patch("/admin/opportunities/{$opportunity->id}/approve")->assertSessionHas('error');
            $this->assertSame(OpportunityStatus::PendingReview, $opportunity->refresh()->status);
        }

        $this->assertDatabaseEmpty('activity_logs');
    }

    public function test_a_rejected_opportunity_can_be_fixed_and_submitted_again(): void
    {
        $opportunity = Opportunity::factory()->pendingReview()->for(Company::factory()->verified())->create();

        $this->patch("/admin/opportunities/{$opportunity->id}/reject")->assertSessionHasErrors('reason');
        $this->patch("/admin/opportunities/{$opportunity->id}/reject", ['reason' => 'No tasks listed'])->assertSessionHas('success');
        $this->assertSame(OpportunityStatus::Rejected, $opportunity->refresh()->status);

        $this->actingAs($opportunity->company->owner)->get('/employer/opportunities')->assertInertia(fn (Assert $page) => $page
            ->where('opportunities.data.0.review_note', 'No tasks listed'));
        $this->patch("/employer/opportunities/{$opportunity->id}/submit")->assertSessionHas('success');

        $this->assertSame(OpportunityStatus::PendingReview, $opportunity->refresh()->status);
        $this->assertNull($opportunity->review_note);
    }

    public function test_a_verification_can_be_taken_back(): void
    {
        $company = Company::factory()->verified()->create();
        $live = Opportunity::factory()->published()->for($company)->create();
        $draft = Opportunity::factory()->for($company)->create();

        $this->patch("/admin/companies/{$company->id}/unverify")->assertSessionHasErrors('reason');
        $this->patch("/admin/companies/{$company->id}/unverify", ['reason' => 'Wrong website'])->assertSessionHas('success');
        $this->patch("/admin/companies/{$company->id}/unverify", ['reason' => 'Wrong website'])->assertSessionHas('error');

        $company->refresh();
        $this->assertSame(VerificationStatus::Pending, $company->verification_status);
        $this->assertNull($company->verified_at);
        $this->assertNull($company->verified_by);
        $this->assertSame(['company.unverified'], $this->loggedActions());
        $this->assertSame(OpportunityStatus::Published, $live->refresh()->status);

        $this->actingAs($company->owner)->patch("/employer/opportunities/{$draft->id}/submit")->assertForbidden();
    }

    public function test_employers_cannot_moderate(): void
    {
        $opportunity = Opportunity::factory()->published()->create();
        $this->actingAs($opportunity->company->owner);

        $this->patch("/admin/companies/{$opportunity->company_id}/verify")->assertForbidden();
        $this->patch("/admin/companies/{$opportunity->company_id}/reject", ['reason' => 'x'])->assertForbidden();
        $this->patch("/admin/companies/{$opportunity->company_id}/unverify", ['reason' => 'x'])->assertForbidden();
        $this->patch("/admin/opportunities/{$opportunity->id}/approve")->assertForbidden();
        $this->patch("/admin/opportunities/{$opportunity->id}/reject", ['reason' => 'x'])->assertForbidden();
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
        $first = Opportunity::factory()->pendingReview()->for($pending)->create(['submitted_at' => now()->subDays(3)]);
        Opportunity::factory()->pendingReview()->for($pending)->create();
        $this->patch("/admin/companies/{$pending->id}/verify");
        $waiting = Company::factory()->create();

        $this->get('/dashboard')->assertInertia(fn (Assert $page) => $page->where('pendingCompanies', 1)
            ->where('pendingOpportunities', 2)
            ->where('activeOpportunities', 0)
            ->has('recentActivity', 1));
        $this->get('/admin/companies')->assertInertia(fn (Assert $page) => $page
            ->where('companies.data.0.id', $waiting->id)
            ->where('companies.data.0.owner.name', $waiting->owner->name)
            ->missing('companies.data.0.owner.email'));
        $this->get('/admin/opportunities')->assertInertia(fn (Assert $page) => $page
            ->has('opportunities.data', 2)
            ->where('opportunities.data.0.id', $first->id));
        $this->get('/admin/opportunities?status=draft')->assertInertia(fn (Assert $page) => $page->where('status', 'pending_review'));
        $this->get('/admin/opportunities?status=removed')->assertInertia(fn (Assert $page) => $page
            ->has('opportunities.data', 1)
            ->where('opportunities.data.0.id', $removed->id));
        $this->get('/admin/activity?action=company.verified')->assertInertia(fn (Assert $page) => $page
            ->has('entries.data', 1)
            ->where('entries.data.0.user.name', $this->admin->name));
        $this->get('/admin/activity?action=company.rejected')->assertInertia(fn (Assert $page) => $page->has('entries.data', 0));
        $this->get('/admin/activity?action[]=x')->assertInertia(fn (Assert $page) => $page->has('entries.data', 1));
    }

    public function test_editing_a_published_opportunity_sends_it_back_to_review(): void
    {
        $opportunity = Opportunity::factory()->published()->for(Company::factory()->verified())->create();
        $url = "/employer/opportunities/{$opportunity->id}";
        $same = $this->editable($opportunity);
        $this->actingAs($opportunity->company->owner);

        $this->put($url, $same)->assertSessionHasNoErrors()->assertSessionHas('success');
        $this->assertSame(OpportunityStatus::Published, $opportunity->refresh()->status);

        $this->put($url, [...$same, 'title' => 'Send me money'])->assertSessionHas('success');
        $this->assertSame(OpportunityStatus::PendingReview, $opportunity->refresh()->status);
        $this->assertSame(['opportunity.submitted'], $this->loggedActions());

        $this->app['auth']->forgetGuards();
        $this->get("/opportunities/{$opportunity->slug}")->assertForbidden();
    }

    public function test_changing_only_the_skills_also_needs_a_new_review(): void
    {
        $opportunity = Opportunity::factory()->published()->create();
        $skill = Skill::factory()->create();

        $this->actingAs($opportunity->company->owner)->put("/employer/opportunities/{$opportunity->id}", [
            ...$this->editable($opportunity),
            'skills' => [['id' => $skill->id, 'is_required' => true]],
        ]);

        $this->assertSame(OpportunityStatus::PendingReview, $opportunity->refresh()->status);
    }

    public function test_an_admin_cannot_approve_a_text_that_changed_after_they_opened_it(): void
    {
        $opportunity = Opportunity::factory()->pendingReview()->for(Company::factory()->verified())->create(['submitted_at' => now()->subDay()]);
        $seen = $this->get('/admin/opportunities')->viewData('page')['props']['opportunities']['data'][0]['submitted_at'];

        $this->actingAs($opportunity->company->owner)
            ->put("/employer/opportunities/{$opportunity->id}", [...$this->editable($opportunity), 'title' => 'Swapped']);

        $this->actingAs($this->admin)->patch("/admin/opportunities/{$opportunity->id}/approve", ['submitted_at' => $seen])->assertSessionHas('error');
        $this->assertSame(OpportunityStatus::PendingReview, $opportunity->refresh()->status);

        $seen = $opportunity->submitted_at->toJSON();
        $this->patch("/admin/opportunities/{$opportunity->id}/approve", ['submitted_at' => $seen])->assertSessionHas('success');
        $this->assertSame(OpportunityStatus::Published, $opportunity->refresh()->status);
    }

    public function test_a_closed_opportunity_cannot_be_rewritten(): void
    {
        $opportunity = Opportunity::factory()->closed()->create(['title' => 'Approved title']);

        $this->actingAs($opportunity->company->owner)
            ->put("/employer/opportunities/{$opportunity->id}", [...$this->editable($opportunity), 'title' => 'Swapped'])
            ->assertSessionHas('error');

        $this->assertSame('Approved title', $opportunity->refresh()->title);
    }

    /**
     * What the edit form sends when nothing was changed.
     *
     * @return array<string, mixed>
     */
    private function editable(Opportunity $opportunity): array
    {
        return [
            ...$opportunity->only(['title', 'description', 'city', 'min_years_experience', 'salary_min', 'salary_max', 'currency']),
            'type' => $opportunity->type->value,
            'work_mode' => $opportunity->work_mode->value,
            'deadline_at' => $opportunity->deadline_at?->toJSON(),
        ];
    }
}
