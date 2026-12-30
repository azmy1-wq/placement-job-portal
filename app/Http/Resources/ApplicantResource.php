<?php

namespace App\Http\Resources;

use App\Enums\ApplicationStatus;
use App\Models\Application;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * An application as its employer sees it, with the contact details of the candidate.
 *
 * @mixin Application
 */
class ApplicantResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $profile = $this->candidateProfile;
        // After a withdrawal the employer has no reason left to contact the candidate or to read the resume.
        $withdrawn = $this->status === ApplicationStatus::Withdrawn;

        return [
            'id' => $this->id,
            'status' => $this->status,
            'next_statuses' => $this->status->nextForEmployer(),
            'applied_at' => $this->applied_at,
            'cover_letter' => $this->cover_letter,
            'has_resume' => ! $withdrawn && $this->resume_path !== null,
            'candidate' => [
                'name' => $profile->user->name,
                'email' => $withdrawn ? null : $profile->user->email,
                'phone' => $withdrawn ? null : $profile->phone,
                'headline' => $profile->headline,
                'city' => $profile->city,
                'years_experience' => $profile->years_experience,
                'skills' => $profile->skills->pluck('name')->all(),
            ],
        ];
    }
}
