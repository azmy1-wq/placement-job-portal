<?php

namespace App\Enums;

enum UserRole: string
{
    case Candidate = 'candidate';
    case Employer = 'employer';
    case Admin = 'admin';

    /**
     * Roles a visitor may choose when registering. Admins are never self-assigned.
     *
     * @return list<self>
     */
    public static function selfAssignable(): array
    {
        return [self::Candidate, self::Employer];
    }
}
