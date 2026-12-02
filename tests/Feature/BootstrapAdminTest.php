<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BootstrapAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_admin_bootstrap_is_idempotent(): void
    {
        putenv('BOOTSTRAP_ADMIN_NAME=Launch Admin');
        putenv('BOOTSTRAP_ADMIN_EMAIL=launch-admin@example.test');
        putenv('BOOTSTRAP_ADMIN_PASSWORD=long-test-password-123');

        try {
            $this->artisan('app:bootstrap-admin')->assertExitCode(0);

            $admin = User::where('email', 'launch-admin@example.test')->firstOrFail();
            $this->assertSame(User::ROLE_ADMIN, $admin->role);
            $this->assertSame('Launch Admin', $admin->name);
            $passwordHash = $admin->password;

            $this->artisan('app:bootstrap-admin')
                ->expectsOutput('An administrator already exists; bootstrap made no changes.')
                ->assertExitCode(0);

            $this->assertSame($passwordHash, $admin->fresh()->password);
        } finally {
            putenv('BOOTSTRAP_ADMIN_NAME');
            putenv('BOOTSTRAP_ADMIN_EMAIL');
            putenv('BOOTSTRAP_ADMIN_PASSWORD');
        }
    }
}
