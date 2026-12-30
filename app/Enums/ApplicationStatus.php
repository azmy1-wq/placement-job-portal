<?php

namespace App\Enums;

enum ApplicationStatus: string
{
    case Submitted = 'submitted';
    case UnderReview = 'under_review';
    case Shortlisted = 'shortlisted';
    case Interview = 'interview';
    case Offered = 'offered';
    case Hired = 'hired';
    case Rejected = 'rejected';
    case Withdrawn = 'withdrawn';

    /**
     * Hired and rejected applications can no longer change. A withdrawn one can be reopened by applying again.
     */
    public function isFinal(): bool
    {
        return in_array($this, [self::Hired, self::Rejected], true);
    }
}
