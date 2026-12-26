<?php

namespace App\Http\Requests\Employer;

class UpdateCompanyRequest extends StoreCompanyRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('company'));
    }
}
