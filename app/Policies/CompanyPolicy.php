<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function view(?User $user, Company $company): bool
    {
        return $company->isVerified()
            || ($user !== null && ($user->hasRole(UserRole::Admin) || $user->ownsCompany($company->id)));
    }

    public function verify(User $user, Company $company): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Employer);
    }

    public function update(User $user, Company $company): bool
    {
        return $user->ownsCompany($company->id);
    }

    public function delete(User $user, Company $company): bool
    {
        return $user->ownsCompany($company->id);
    }
}
