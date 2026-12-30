<?php

namespace App\Http\Requests\Candidate;

use App\Models\CandidateEducation;
use Illuminate\Foundation\Http\FormRequest;

class EducationRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CandidateEducation|null $education Null when the entry is being created. */
        $education = $this->route('education');
        $profile = $education ? $education->candidateProfile : $this->user()->candidateProfile;

        return $profile !== null && $this->user()->can('update', $profile);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'institution' => ['required', 'string', 'max:150'],
            'degree' => ['required', 'string', 'max:150'],
            'field_of_study' => ['nullable', 'string', 'max:150'],
            'start_year' => ['required', 'integer', 'between:1950,'.(now()->year + 1)],
            'end_year' => ['nullable', 'integer', 'gte:start_year', 'max:'.(now()->year + 10)],
        ];
    }
}
