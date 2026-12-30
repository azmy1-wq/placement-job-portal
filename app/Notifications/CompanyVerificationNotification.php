<?php

namespace App\Notifications;

use App\Enums\VerificationStatus;
use App\Models\Company;

/**
 * Tells an employer what an admin decided about the company, and why.
 */
class CompanyVerificationNotification extends PortalNotification
{
    /**
     * The status is passed in, because it may change again before the job runs.
     */
    public function __construct(
        public readonly Company $company,
        public readonly VerificationStatus $status,
        public readonly ?string $reason = null,
    ) {}

    protected function title(): string
    {
        return match ($this->status) {
            VerificationStatus::Verified => "{$this->company->name} is verified",
            VerificationStatus::Rejected => "{$this->company->name} was not verified",
            VerificationStatus::Pending => "{$this->company->name} is no longer verified",
        };
    }

    protected function message(): string
    {
        return $this->status === VerificationStatus::Verified
            ? 'You can now submit opportunities and search candidates.'
            : "Reason: {$this->reason}";
    }

    protected function path(): string
    {
        return route('employer.company.show', [], false);
    }
}
