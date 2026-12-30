<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AccountService
{
    public function __construct(private readonly ApplicationService $applications) {}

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
