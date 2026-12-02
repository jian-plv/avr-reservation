<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /** Demo accounts. All use the password "password" – change before going live. */
    public function run(): void
    {
        $users = [
            ['Angela Bautista', 'admin@school.test', User::ROLE_ADMIN],
            ['Ramon Dela Cruz', 'lab@school.test', User::ROLE_LAB_INCHARGE],
            ['Maria Santos', 'faculty1@school.test', User::ROLE_FACULTY],
            ['Jose Reyes', 'faculty2@school.test', User::ROLE_FACULTY],
            ['Liza Mendoza', 'faculty3@school.test', User::ROLE_FACULTY],
        ];

        foreach ($users as [$name, $email, $role]) {
            // Password is hashed automatically by the User model's "hashed" cast.
            User::updateOrCreate(['email' => $email], [
                'name' => $name, 'password' => 'password', 'role' => $role, 'email_verified_at' => now(),
            ]);
        }
    }
}
