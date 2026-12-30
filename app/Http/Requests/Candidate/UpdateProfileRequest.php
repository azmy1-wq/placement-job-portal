<?php

namespace App\Http\Requests\Candidate;

class UpdateProfileRequest extends StoreProfileRequest
{
    public function authorize(): bool
    {
        $profile = $this->user()->candidateProfile;

        return $profile !== null && $this->user()->can('update', $profile);
    }
}
