<?php

namespace App\Notifications;

use App\Models\Company;

/**
 * Tells the admins that a new or renamed company waits for them.
 */
class CompanyAwaitingVerificationNotification extends PortalNotification
{
    public function __construct(public readonly Company $company) {}

    protected function title(): string
    {
        return "Company to verify: {$this->company->name}";
    }

    protected function message(): string
    {
        return "{$this->company->name} is waiting for verification.";
    }

    protected function path(): string
    {
        return route('admin.companies.index', [], false);
    }
}
