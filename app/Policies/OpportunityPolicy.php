<?php

namespace App\Policies;

use App\Enums\OpportunityStatus;
use App\Enums\UserRole;
use App\Models\Opportunity;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class OpportunityPolicy
{
    /**
     * Guests may browse, so the user is optional. A closed or expired offer keeps its page, which says
     * that it no longer accepts applications. Any other offer stays private.
     */
    public function view(?User $user, Opportunity $opportunity): bool
    {
        return $opportunity->isPublic()
            || ($user !== null && ($user->hasRole(UserRole::Admin) || $user->ownsCompany($opportunity->company_id)));
    }

    /**
     * Still allowed after a removal, because the applications are kept.
     */
    public function viewApplications(User $user, Opportunity $opportunity): bool
    {
        return $user->ownsCompany($opportunity->company_id);
    }

    /**
     * Approve or reject before publication.
     */
    public function review(User $user, Opportunity $opportunity): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    /**
     * Moderation. An admin can take an opportunity down but never edit it.
     */
    public function remove(User $user, Opportunity $opportunity): bool
    {
        return $user->hasRole(UserRole::Admin);
    }

    public function create(User $user): bool
    {
        return $user->hasRole(UserRole::Employer) && $user->company !== null;
    }

    /**
     * An opportunity removed by an admin is frozen, so its owner cannot bring it back.
     */
    public function update(User $user, Opportunity $opportunity): bool
    {
        return $user->ownsCompany($opportunity->company_id)
            && $opportunity->status !== OpportunityStatus::Removed;
    }

    public function submit(User $user, Opportunity $opportunity): Response
    {
        if (! $this->update($user, $opportunity)) {
            return Response::deny();
        }

        return $user->company->isVerified()
            ? Response::allow()
            : Response::deny('Your company must be verified before you can submit opportunities.');
    }

    public function close(User $user, Opportunity $opportunity): bool
    {
        return $this->update($user, $opportunity);
    }

    public function delete(User $user, Opportunity $opportunity): bool
    {
        return $this->update($user, $opportunity);
    }
}
