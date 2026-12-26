<?php

namespace App\Policies;

use App\Enums\UserRole;
use App\Models\CandidateProfile;
use App\Models\User;

class CandidateProfilePolicy
{
    /**
     * Employers see a profile only once its owner has applied to them.
     */
    public function view(User $user, CandidateProfile $profile): bool
    {
        if ($user->hasRole(UserRole::Admin) || $this->owns($user, $profile)) {
            return true;
        }

        return $user->hasRole(UserRole::Employer)
            && $user->company !== null
            && $profile->applications()->forCompany($user->company)->exists();
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Candidate);
    }

    public function update(User $user, CandidateProfile $profile): bool
    {
        return $this->owns($user, $profile);
    }

    public function delete(User $user, CandidateProfile $profile): bool
    {
        return $this->owns($user, $profile);
    }

    private function owns(User $user, CandidateProfile $profile): bool
    {
        return $user->hasRole(UserRole::Candidate) && $profile->user_id === $user->id;
    }
}
