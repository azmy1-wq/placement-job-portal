<?php

namespace App\Http\Requests\Candidate;

use App\Models\CandidateExperience;
use Illuminate\Foundation\Http\FormRequest;

class ExperienceRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var CandidateExperience|null $experience Null when the entry is being created. */
        $experience = $this->route('experience');
        $profile = $experience ? $experience->candidateProfile : $this->user()->candidateProfile;

        return $profile !== null && $this->user()->can('update', $profile);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:150'],
            'job_title' => ['required', 'string', 'max:150'],
            'start_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date', 'before_or_equal:today'],
            'description' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
