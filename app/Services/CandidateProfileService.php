<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\CandidateProfile;
use App\Models\User;

class CandidateProfileService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(User $user, array $data): CandidateProfile
    {
        if ($user->candidateProfile()->exists()) {
            throw new BusinessRuleException('You already have a profile.');
        }

        return $user->candidateProfile()->create($data);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(CandidateProfile $profile, array $data): void
    {
        $profile->update($data);
    }

    /**
     * Replaces the whole skill list, so a skill left out of the form is removed.
     *
     * @param  list<array{id: int, proficiency: int}>  $skills
     */
    public function syncSkills(CandidateProfile $profile, array $skills): void
    {
        $profile->skills()->sync(
            collect($skills)->mapWithKeys(fn (array $skill): array => [
                $skill['id'] => ['proficiency' => $skill['proficiency']],
            ])
        );
    }

    /**
     * Deleting a profile would also delete its applications, which employers still need.
     */
    public function delete(CandidateProfile $profile): void
    {
        if ($profile->applications()->exists()) {
            throw new BusinessRuleException('A profile that has applications cannot be deleted.');
        }

        $profile->delete();
    }
}
