<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\OpportunityStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use App\Notifications\CompanyVerificationNotification;
use App\Notifications\OpportunityReviewedNotification;
use App\Notifications\PortalNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ModerationService
{
    public function __construct(private readonly ActivityLogger $activity) {}

    /**
     * The review queue is oldest first, so nobody waits behind newer offers. The other lists are newest first.
     *
     * @return LengthAwarePaginator<int, Opportunity>
     */
    public function opportunities(OpportunityStatus $status): LengthAwarePaginator
    {
        $query = Opportunity::query()
            ->select(['id', 'company_id', 'title', 'slug', 'status', 'submitted_at', 'published_at'])
            ->with('company:id,name,verification_status')
            ->withCount('applications')
            ->where('status', $status);

        return ($status === OpportunityStatus::PendingReview
            ? $query->oldest('submitted_at')->oldest('id')
            : $query->latest('published_at')->latest('id')
        )->paginate(20);
    }

    public function verifyCompany(Company $company, User $admin): void
    {
        DB::transaction(function () use ($company, $admin): void {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);
            $previous = $company->verification_status;

            if ($company->isVerified()) {
                throw new BusinessRuleException('This company is already verified.');
            }

            $company->verification_status = VerificationStatus::Verified;
            $company->verified_at = now();
            $company->verifier()->associate($admin);
            $company->save();

            $this->activity->record(ActivityAction::CompanyVerified, $company, $admin, [
                'name' => $company->name,
                'from' => $previous,
                'to' => VerificationStatus::Verified,
            ]);

            $this->notifyOwner($company, new CompanyVerificationNotification($company, VerificationStatus::Verified));
        });
    }

    public function rejectCompany(Company $company, User $admin, string $reason): void
    {
        DB::transaction(function () use ($company, $admin, $reason): void {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);

            if ($company->verification_status !== VerificationStatus::Pending) {
                throw new BusinessRuleException('Only a pending company can be rejected.');
            }

            $company->verification_status = VerificationStatus::Rejected;
            $company->save();

            $this->activity->record(ActivityAction::CompanyRejected, $company, $admin, [
                'name' => $company->name,
                'from' => VerificationStatus::Pending,
                'to' => VerificationStatus::Rejected,
                'reason' => $reason,
            ]);

            $this->notifyOwner($company, new CompanyVerificationNotification($company, VerificationStatus::Rejected, $reason));
        });
    }

    /**
     * Takes a verification back. The company cannot submit new opportunities, but its live ones stay online:
     * remove them one by one if they are a problem too.
     */
    public function unverifyCompany(Company $company, User $admin, string $reason): void
    {
        DB::transaction(function () use ($company, $admin, $reason): void {
            $company = Company::query()->lockForUpdate()->findOrFail($company->id);

            if (! $company->isVerified()) {
                throw new BusinessRuleException('This company is not verified.');
            }

            $company->verification_status = VerificationStatus::Pending;
            $company->verified_at = null;
            $company->verifier()->dissociate();
            $company->save();

            $this->activity->record(ActivityAction::CompanyUnverified, $company, $admin, [
                'name' => $company->name,
                'from' => VerificationStatus::Verified,
                'to' => VerificationStatus::Pending,
                'reason' => $reason,
            ]);

            $this->notifyOwner($company, new CompanyVerificationNotification($company, VerificationStatus::Pending, $reason));
        });
    }

    public function approveOpportunity(Opportunity $opportunity, User $admin, ?Carbon $reviewedVersion = null): void
    {
        DB::transaction(function () use ($opportunity, $admin, $reviewedVersion): void {
            $opportunity = $this->lockPending($opportunity);

            if ($reviewedVersion !== null && ! $reviewedVersion->equalTo($opportunity->submitted_at)) {
                throw new BusinessRuleException('The employer changed this opportunity after you opened it. Read it again before approving.');
            }

            // Both can change while the opportunity waits in the queue.
            if (! $opportunity->company->isVerified()) {
                throw new BusinessRuleException('Verify the company before approving its opportunities.');
            }

            if ($opportunity->deadline_at?->isPast()) {
                throw new BusinessRuleException('The deadline has passed. Reject it so the employer can set a new one.');
            }

            $opportunity->status = OpportunityStatus::Published;
            $opportunity->published_at = now();
            $opportunity->save();

            $this->activity->record(ActivityAction::OpportunityApproved, $opportunity, $admin, [
                'title' => $opportunity->title,
                'from' => OpportunityStatus::PendingReview,
                'to' => OpportunityStatus::Published,
            ]);

            $this->notifyOwner($opportunity->company, new OpportunityReviewedNotification($opportunity, OpportunityStatus::Published));
        });
    }

    /**
     * The employer sees the reason, can edit the opportunity and submit it again.
     */
    public function rejectOpportunity(Opportunity $opportunity, User $admin, string $reason): void
    {
        DB::transaction(function () use ($opportunity, $admin, $reason): void {
            $opportunity = $this->lockPending($opportunity);

            $opportunity->status = OpportunityStatus::Rejected;
            $opportunity->review_note = $reason;
            $opportunity->save();

            $this->activity->record(ActivityAction::OpportunityRejected, $opportunity, $admin, [
                'title' => $opportunity->title,
                'from' => OpportunityStatus::PendingReview,
                'to' => OpportunityStatus::Rejected,
                'reason' => $reason,
            ]);

            $this->notifyOwner($opportunity->company, new OpportunityReviewedNotification($opportunity, OpportunityStatus::Rejected, $reason));
        });
    }

    /**
     * Removing hides the page and freezes the opportunity. Its applications are kept.
     */
    public function removeOpportunity(Opportunity $opportunity, User $admin, string $reason): void
    {
        DB::transaction(function () use ($opportunity, $admin, $reason): void {
            $opportunity = Opportunity::query()->lockForUpdate()->findOrFail($opportunity->id);
            $previous = $opportunity->status;

            if (! $opportunity->isPublic()) {
                throw new BusinessRuleException('Only a published or closed opportunity can be removed.');
            }

            $opportunity->status = OpportunityStatus::Removed;
            $opportunity->save();

            $this->activity->record(ActivityAction::OpportunityRemoved, $opportunity, $admin, [
                'title' => $opportunity->title,
                'from' => $previous,
                'to' => OpportunityStatus::Removed,
                'reason' => $reason,
            ]);

            $this->notifyOwner($opportunity->company, new OpportunityReviewedNotification($opportunity, OpportunityStatus::Removed, $reason));
        });
    }

    /**
     * Queued only once the transaction is saved, so a rollback never announces a decision that did not happen.
     */
    private function notifyOwner(Company $company, PortalNotification $notification): void
    {
        $company->owner->notify($notification->afterCommit());
    }

    /**
     * Read again under a lock, so two admins cannot decide on the same opportunity.
     */
    private function lockPending(Opportunity $opportunity): Opportunity
    {
        $opportunity = Opportunity::query()->with('company')->lockForUpdate()->findOrFail($opportunity->id);

        if ($opportunity->status !== OpportunityStatus::PendingReview) {
            throw new BusinessRuleException('This opportunity is not waiting for review.');
        }

        return $opportunity;
    }
}
