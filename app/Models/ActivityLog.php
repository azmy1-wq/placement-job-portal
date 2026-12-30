<?php

namespace App\Models;

use App\Enums\ActivityAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * The audit trail. Entries are written by ActivityLogger and never change afterwards.
 */
class ActivityLog extends Model
{
    /**
     * Rows are only ever added, so there is no updated_at column.
     */
    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('An activity log entry cannot be changed.'));
        static::deleting(fn () => throw new LogicException('An activity log entry cannot be deleted.'));
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'action' => ActivityAction::class,
            'properties' => 'array',
        ];
    }

    /**
     * Null once the account has been deleted.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
