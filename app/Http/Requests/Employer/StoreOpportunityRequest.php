<?php

namespace App\Http\Requests\Employer;

use App\Enums\OpportunityType;
use App\Enums\WorkMode;
use App\Models\Opportunity;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOpportunityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create', Opportunity::class);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:20000'],
            'type' => ['required', Rule::enum(OpportunityType::class)],
            'work_mode' => ['required', Rule::enum(WorkMode::class)],
            'city' => ['nullable', 'required_unless:work_mode,remote', 'string', 'max:100'],
            'min_years_experience' => ['required', 'integer', 'between:0,60'],
            'salary_min' => ['nullable', 'integer', 'between:0,100000000'],
            'salary_max' => ['nullable', 'integer', 'between:0,100000000', Rule::when($this->filled('salary_min'), ['gte:salary_min'])],
            'currency' => ['nullable', 'required_with:salary_min,salary_max', 'string', 'regex:/^[A-Z]{3}$/'],
            'deadline_at' => $this->deadlineRules(),
            'skills' => ['sometimes', 'array', 'max:20'],
            'skills.*.id' => ['required', 'integer', 'distinct', 'exists:skills,id'],
            'skills.*.is_required' => ['required', 'boolean'],
        ];
    }

    /**
     * @return list<string>
     */
    protected function deadlineRules(): array
    {
        return ['nullable', 'date', 'after:now'];
    }
}
