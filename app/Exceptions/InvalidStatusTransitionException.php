<?php

namespace App\Exceptions;

/**
 * The requested status is not one of the next steps, so the value itself is refused (422) rather than a conflict (409).
 */
class InvalidStatusTransitionException extends BusinessRuleException
{
    protected int $status = 422;
}
