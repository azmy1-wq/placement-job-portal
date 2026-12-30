<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\CandidateProfile;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class CandidateProfilePolicy
{
    /**
     * Verification stops anyone from registering a company just to browse people.
     */
    public function search(User $user): Response
    {
        return match (true) {
            ! $user->hasRole(UserRole::Employer) => Response::deny(),
            $user->company?->isVerified() ?? false => Response::allow(),
            default => Response::deny('Your company must be verified before you can search candidates.'),
        };
    }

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
            && $profile->applications()->forCompany($user->company)->where('status', '!=', ApplicationStatus::Withdrawn)->exists();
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
