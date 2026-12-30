<?php

namespace App\Http\Requests\Employer;

use App\Models\Opportunity;
use Illuminate\Support\Carbon;
use Throwable;

class UpdateOpportunityRequest extends StoreOpportunityRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('opportunity'));
    }

    /**
     * An unchanged deadline may be in the past. Otherwise a typo could not be fixed after it expires.
     *
     * @return list<string>
     */
    protected function deadlineRules(): array
    {
        return $this->deadlineIsUnchanged() ? ['nullable', 'date'] : parent::deadlineRules();
    }

    private function deadlineIsUnchanged(): bool
    {
        /** @var Opportunity $opportunity */
        $opportunity = $this->route('opportunity');

        if ($opportunity->deadline_at === null || ! is_string($this->input('deadline_at'))) {
            return false;
        }

        try {
            return Carbon::parse($this->input('deadline_at'))->equalTo($opportunity->deadline_at);
        } catch (Throwable) {
            return false;
        }
    }
}
