<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountService
{
    public function __construct(
        private readonly ApplicationService $applications,
        private readonly ActivityLogger $activity,
    ) {}

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function register(array $data, UserRole $role): User
    {
        if (! in_array($role, UserRole::selfAssignable(), true)) {
            throw new InvalidArgumentException('This role cannot be chosen at registration.');
        }

        $user = new User($data);
        $user->role = $role;
        $user->save();

        event(new Registered($user));

        return $user;
    }

    /**
     * Admins are created on the server only. The email counts as confirmed, because that person chose it there.
     *
     * @param  array{name: string, email: string, password: string}  $data
     */
    public function createAdmin(array $data): User
    {
        $user = new User($data);
        $user->role = UserRole::Admin;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    /**
     * Ends the API tokens. Open sessions end on the next request, see EnsureUserIsActive.
     */
    public function suspend(User $user, User $admin, string $reason): void
    {
        $this->changeStatus($user, $admin, UserStatus::Suspended, ActivityAction::UserSuspended, ['reason' => $reason]);
    }

    public function reactivate(User $user, User $admin): void
    {
        $this->changeStatus($user, $admin, UserStatus::Active, ActivityAction::UserReactivated);
    }

    /**
     * @param  array<string, string>  $properties
     */
    private function changeStatus(User $user, User $admin, UserStatus $to, ActivityAction $action, array $properties = []): void
    {
        DB::transaction(function () use ($user, $admin, $to, $action, $properties): void {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
            $from = $user->status;

            if ($from === $to) {
                throw new BusinessRuleException("This account is already {$to->value}.");
            }

            $user->status = $to;
            $user->save();

            if ($to === UserStatus::Suspended) {
                $user->tokens()->delete();
            }

            // No name or email: log entries are kept after the account is deleted.
            $this->activity->record($action, $user, $admin, ['from' => $from, 'to' => $to, ...$properties]);
        });
    }

    public function delete(User $user): void
    {
        if ($user->company()->exists()) {
            throw new BusinessRuleException('Delete your company profile before deleting your account.');
        }

        $resumes = $user->candidateProfile?->applications()->pluck('resume_path')->all() ?? [];

        DB::transaction(function () use ($user): void {
            // No foreign key reaches these tables, so the database would leave the rows behind.
            $user->tokens()->delete();
            $user->notifications()->delete();
            $user->delete();
        });

        // The database rows go with the user, but the files do not.
        $this->applications->deleteResumes($resumes);
    }
}
