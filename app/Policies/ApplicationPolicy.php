<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\UserRole;
use App\Models\Application;
use App\Models\Opportunity;
use App\Models\User;

class ApplicationPolicy
{
    public function view(User $user, Application $application): bool
    {
        return $user->hasRole(UserRole::Admin)
            || $this->isApplicant($user, $application)
            || $this->isRecruiter($user, $application);
    }

    /**
     * The resume is part of the application, so the same people may read it.
     */
    public function downloadResume(User $user, Application $application): bool
    {
        if ($application->status === ApplicationStatus::Withdrawn && $this->isRecruiter($user, $application)) {
            return false;
        }

        return $this->view($user, $application);
    }

    /**
     * Duplicates are not checked here: the unique index is what prevents them.
     */
    public function create(User $user, Opportunity $opportunity): bool
    {
        return $user->hasRole(UserRole::Candidate)
            && $user->candidateProfile !== null
            && $opportunity->isActive();
    }

    public function withdraw(User $user, Application $application): bool
    {
        return $this->isApplicant($user, $application)
            && $application->status->canBeWithdrawn();
    }

    /**
     * Only the employer who received it. Admins can read an application but not move it.
     */
    public function updateStatus(User $user, Application $application): bool
    {
        return $this->isRecruiter($user, $application);
    }

    private function isApplicant(User $user, Application $application): bool
    {
        return $user->hasRole(UserRole::Candidate)
            && $user->candidateProfile?->id === $application->candidate_profile_id;
    }

    private function isRecruiter(User $user, Application $application): bool
    {
        return $user->ownsCompany($application->opportunity->company_id);
    }
}
