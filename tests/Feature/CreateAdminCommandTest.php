<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_creates_admin_with_hidden_password_prompts(): void
    {
        $this->artisan('app:create-admin')
            ->expectsQuestion('Username', 'Bapak')
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertSuccessful();

        $admin = User::where('username', 'bapak')->firstOrFail();
        $this->assertSame(Role::Admin, $admin->role);
        $this->assertTrue(Hash::check('rahasia123', $admin->password));
    }

    public function test_rejects_mismatched_password(): void
    {
        $this->artisan('app:create-admin', ['username' => 'bapak'])
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'beda12345')
            ->assertFailed();

        $this->assertDatabaseCount('users', 0);
    }

    public function test_rejects_existing_username(): void
    {
        User::factory()->create(['username' => 'bapak']);

        $this->artisan('app:create-admin', ['username' => 'bapak'])
            ->expectsQuestion('Password (minimal 8 karakter)', 'rahasia123')
            ->expectsQuestion('Ulangi password', 'rahasia123')
            ->assertFailed();

        $this->assertDatabaseCount('users', 1);
    }
}
