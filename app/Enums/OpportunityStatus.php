<?php

namespace App\Enums;

enum OpportunityStatus: string
{
    case Draft = 'draft';
    case PendingReview = 'pending_review';
    case Rejected = 'rejected';
    case Published = 'published';
    case Closed = 'closed';
    case Removed = 'removed';

    /**
     * The employer still has to act before an admin looks at it.
     */
    public function canBeSubmitted(): bool
    {
        return $this === self::Draft || $this === self::Rejected;
    }
}
