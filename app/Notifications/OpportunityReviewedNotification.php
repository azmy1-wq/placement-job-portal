<?php

namespace App\Notifications;

use App\Enums\OpportunityStatus;
use App\Models\Opportunity;

/**
 * Tells an employer that an admin published, rejected or removed an opportunity.
 */
class OpportunityReviewedNotification extends PortalNotification
{
    /**
     * The status is passed in, because it may change again before the job runs.
     */
    public function __construct(
        public readonly Opportunity $opportunity,
        public readonly OpportunityStatus $status,
        public readonly ?string $reason = null,
    ) {}

    protected function title(): string
    {
        return match ($this->status) {
            OpportunityStatus::Published => "Published: {$this->opportunity->title}",
            OpportunityStatus::Removed => "Removed: {$this->opportunity->title}",
            default => "Changes needed: {$this->opportunity->title}",
        };
    }

    protected function message(): string
    {
        return $this->status === OpportunityStatus::Published
            ? 'Candidates can now see it and apply.'
            : "Reason: {$this->reason}";
    }

    protected function path(): string
    {
        return route('employer.opportunities.index', [], false);
    }
}
