<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Enums\VerificationStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Company;
use App\Models\User;
use App\Notifications\CompanyAwaitingVerificationNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class CompanyService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $owner, array $data): Company
    {
        if ($owner->company()->exists()) {
            throw new BusinessRuleException('You already have a company.');
        }

        $company = new Company($data);
        $company->slug = Str::slug($data['name']).'-'.Str::lower(Str::random(6));
        $company->owner()->associate($owner);
        $company->save();

        $this->askForVerification($company);

        return $company;
    }

    /**
     * A new name or website sends the company back to verification. Otherwise a verified
     * employer could rename itself after another business and keep the badge.
     *
     * @param  array<string, mixed>  $data
     */
    public function update(Company $company, array $data): void
    {
        $company->fill($data);

        if ($company->isDirty(['name', 'website'])) {
            $company->verification_status = VerificationStatus::Pending;
            $company->verified_at = null;
            $company->verified_by = null;
        }

        $needsReview = $company->isDirty('name') || $company->isDirty('website');
        $company->save();

        if ($needsReview) {
            $this->askForVerification($company);
        }
    }

    public function delete(Company $company): void
    {
        if ($company->opportunities()->exists()) {
            throw new BusinessRuleException('A company that has opportunities cannot be deleted.');
        }

        $company->delete();
    }

    private function askForVerification(Company $company): void
    {
        $admins = User::query()->where('role', UserRole::Admin)->where('status', UserStatus::Active)->get();

        Notification::send($admins, new CompanyAwaitingVerificationNotification($company));
    }
}
