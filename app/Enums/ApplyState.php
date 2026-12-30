<?php

namespace App\Enums;

/**
 * What the Apply panel of an opportunity shows to the current visitor.
 */
enum ApplyState: string
{
    case Open = 'open';
    case NeedsLogin = 'needs_login';
    case NeedsProfile = 'needs_profile';
    case Applied = 'applied';
    case Closed = 'closed';
    case NotCandidate = 'not_candidate';
}
