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

    /**
     * What the employer may choose next: one step forward, or a rejection.
     *
     * @return list<self>
     */
    public function nextForEmployer(): array
    {
        return match ($this) {
            self::Submitted => [self::UnderReview, self::Rejected],
            self::UnderReview => [self::Shortlisted, self::Rejected],
            self::Shortlisted => [self::Interview, self::Rejected],
            self::Interview => [self::Offered, self::Rejected],
            self::Offered => [self::Hired, self::Rejected],
            self::Hired, self::Rejected, self::Withdrawn => [],
        };
    }

    public function canBeWithdrawn(): bool
    {
        return ! $this->isFinal() && $this !== self::Withdrawn;
    }

    public function label(): string
    {
        return ucfirst(str_replace('_', ' ', $this->value));
    }
}
