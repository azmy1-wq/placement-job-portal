<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * The only way to create an admin outside the sample data. The password is asked for, so it never
 * ends up in the shell history.
 */
#[Signature('portal:create-admin {email} {name}')]
#[Description('Create an administrator account')]
class CreateAdmin extends Command
{
    public function handle(AccountService $accounts): int
    {
        $validator = Validator::make([
            'name' => $this->argument('name'),
            'email' => $this->argument('email'),
            'password' => $this->secret('Password (12 characters or more)'),
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'lowercase', 'email', 'max:255', Rule::unique(User::class)],
            'password' => ['required', 'string', Password::min(12)],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = $accounts->createAdmin($validator->validated());
        $this->info("Admin {$admin->email} created.");

        return self::SUCCESS;
    }
}
