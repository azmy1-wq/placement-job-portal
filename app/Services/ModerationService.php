<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\OpportunityStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Company;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class ModerationService
{
    public function __construct(private readonly ActivityLogger $activity) {}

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
        });
    }
}
