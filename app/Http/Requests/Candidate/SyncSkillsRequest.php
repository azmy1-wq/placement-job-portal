<?php

namespace App\Http\Requests\Candidate;

use Illuminate\Foundation\Http\FormRequest;

class SyncSkillsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $profile = $this->user()->candidateProfile;

        return $profile !== null && $this->user()->can('update', $profile);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'skills' => ['present', 'array', 'max:30'],
            'skills.*.id' => ['required', 'integer', 'distinct', 'exists:skills,id'],
            'skills.*.proficiency' => ['required', 'integer', 'between:1,5'],
        ];
    }
}
