<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BootstrapLibraryAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_first_administrator_is_created_from_secure_cli_prompts(): void
    {
        $this->artisan('library:bootstrap-admin')
            ->expectsQuestion('Administrator name', 'Library Admin')
            ->expectsQuestion('Administrator email', 'ADMIN@example.invalid')
            ->expectsQuestion('Choose a password', 'Secure!LibraryPass123')
            ->expectsQuestion('Confirm the password', 'Secure!LibraryPass123')
            ->assertExitCode(0);

        $user = User::query()->firstOrFail();
        $this->assertSame('admin@example.invalid', $user->email);
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('Secure!LibraryPass123', $user->password));
        $this->actingAs($user)->get(route('dashboard'))->assertOk();
    }

    public function test_bootstrap_refuses_to_run_after_any_account_exists(): void
    {
        User::factory()->create();

        $this->artisan('library:bootstrap-admin')
            ->expectsOutputToContain('only allowed before the first user')
            ->assertExitCode(1);

        $this->assertSame(1, User::query()->count());
    }

    public function test_weak_password_does_not_create_an_administrator(): void
    {
        $this->artisan('library:bootstrap-admin')
            ->expectsQuestion('Administrator name', 'Library Admin')
            ->expectsQuestion('Administrator email', 'admin@example.invalid')
            ->expectsQuestion('Choose a password', 'weak')
            ->expectsQuestion('Confirm the password', 'weak')
            ->expectsOutputToContain('password')
            ->assertExitCode(1);

        $this->assertSame(0, User::query()->count());
    }
}
