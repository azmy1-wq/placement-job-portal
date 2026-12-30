<?php

namespace App\Http\Requests\Candidate;

use App\Models\CandidateProfile;
use Illuminate\Foundation\Http\FormRequest;

class StoreProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', CandidateProfile::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'headline' => ['required', 'string', 'max:150'],
            'bio' => ['nullable', 'string', 'max:5000'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+() .-]+$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'years_experience' => ['required', 'integer', 'between:0,60'],
            'is_searchable' => ['required', 'boolean'],
        ];
    }
}
