<?php

namespace App\Http\Resources;

use App\Models\CandidateProfile;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/**
 * What an employer sees in the candidate search. Email, phone and resume are left out: opting in to the
 * search does not share them, applying does.
 *
 * @mixin CandidateProfile
 */
class CandidateResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->user->name,
            'headline' => $this->headline,
            'bio' => Str::limit($this->bio ?? '', 200),
            'city' => $this->city,
            'years_experience' => $this->years_experience,
            'skills' => $this->skills->pluck('name')->all(),
        ];
    }
}
