<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class BootstrapAdminFromEnvironment extends Command
{
    protected $signature = 'app:bootstrap-admin';

    protected $description = 'Create the first administrator from one-time deployment environment variables';

    public function handle(): int
    {
        $email = strtolower(trim((string) env('BOOTSTRAP_ADMIN_EMAIL')));
        $password = (string) env('BOOTSTRAP_ADMIN_PASSWORD');

        if ($email === '' && $password === '') {
            $this->line('No first-admin bootstrap credentials configured.');

            return self::SUCCESS;
        }

        if (! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 12) {
            $this->error('Set a valid BOOTSTRAP_ADMIN_EMAIL and a BOOTSTRAP_ADMIN_PASSWORD of at least 12 characters.');

            return self::FAILURE;
        }

        if (User::where('role', User::ROLE_ADMIN)->exists()) {
            $this->info('An administrator already exists; bootstrap made no changes.');

            return self::SUCCESS;
        }

        $user = User::where('email', $email)->first();

        if ($user) {
            $user->role = User::ROLE_ADMIN;
            $user->save();
        } else {
            User::create([
                'name' => env('BOOTSTRAP_ADMIN_NAME', 'System Administrator'),
                'email' => $email,
                'password' => Hash::make($password),
                'role' => User::ROLE_ADMIN,
                'email_verified_at' => now(),
            ]);
        }

        $this->info("Initial administrator is ready for {$email}.");

        return self::SUCCESS;
    }
}
