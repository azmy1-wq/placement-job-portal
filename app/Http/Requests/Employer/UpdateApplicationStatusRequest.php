<?php

namespace App\Http\Requests\Employer;

use App\Enums\ApplicationStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApplicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('updateStatus', $this->route('application'));
    }

    /**
     * Only the candidate can submit or withdraw. ApplicationService checks the order of the steps.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'status' => ['required', Rule::enum(ApplicationStatus::class)->except([ApplicationStatus::Submitted, ApplicationStatus::Withdrawn])],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function status(): ApplicationStatus
    {
        return ApplicationStatus::from($this->validated('status'));
    }
}
