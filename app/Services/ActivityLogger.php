<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Call it inside the transaction of the change it describes, so neither can be saved without the other.
     * Leave personal data out of the properties: entries are kept after an account is deleted.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(ActivityAction $action, Model $subject, User $actor, array $properties = []): void
    {
        $log = new ActivityLog;
        $log->user_id = $actor->id;
        $log->action = $action;
        $log->subject_type = $subject->getMorphClass();
        $log->subject_id = $subject->getKey();
        $log->properties = $properties;
        $log->save();
    }
}
