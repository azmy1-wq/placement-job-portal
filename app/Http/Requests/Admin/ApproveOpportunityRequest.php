<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;

/**
 * The admin sends back the submission date they saw, so an edit made in the meantime is not approved unread.
 */
class ApproveOpportunityRequest extends FormRequest
{
    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['submitted_at' => ['nullable', 'date']];
    }

    public function reviewedVersion(): ?Carbon
    {
        $date = $this->validated('submitted_at');

        return $date === null ? null : Carbon::parse($date);
    }
}
