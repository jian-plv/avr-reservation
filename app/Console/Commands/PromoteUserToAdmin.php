<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class PromoteUserToAdmin extends Command
{
    protected $signature = 'app:promote-admin {email : Email address of the already registered account}';

    protected $description = 'Promote an existing account to the administrator role';

    public function handle(): int
    {
        $user = User::where('email', strtolower($this->argument('email')))->first();

        if (! $user) {
            $this->error('No account exists with that email. Register the account first.');

            return self::FAILURE;
        }

        if ($user->isAdmin()) {
            $this->info("{$user->email} is already an administrator.");

            return self::SUCCESS;
        }

        if (! $this->confirm("Promote {$user->email} to administrator?")) {
            $this->warn('No role changes were made.');

            return self::SUCCESS;
        }

        $user->role = User::ROLE_ADMIN;
        $user->save();

        $this->info("{$user->email} is now an administrator.");

        return self::SUCCESS;
    }
}
