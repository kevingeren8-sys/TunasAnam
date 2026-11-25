<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_creates_cashier(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post('/users', [
            'username' => 'Budi',
            'role' => 'cashier',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('users.index'));

        $budi = User::where('username', 'budi')->firstOrFail();
        $this->assertSame(Role::Cashier, $budi->role);
        $this->assertTrue(Hash::check('rahasia123', $budi->password));
    }

    public function test_username_must_be_unique_and_valid(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->create(['username' => 'budi']);

        $payload = ['role' => 'cashier', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'];

        $this->actingAs($admin)->post('/users', ['username' => 'BUDI', ...$payload])->assertSessionHasErrors('username');
        $this->post('/users', ['username' => 'ab', ...$payload])->assertSessionHasErrors('username');
        $this->post('/users', ['username' => 'budi santoso', ...$payload])->assertSessionHasErrors('username');
    }

    public function test_update_without_password_keeps_old_password(): void
    {
        $admin = User::factory()->admin()->create();
        $cashier = User::factory()->create(['password' => 'lama12345']);

        $this->actingAs($admin)->put("/users/{$cashier->id}", [
            'username' => 'kasir.baru',
            'role' => 'admin',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('users.index'));

        $cashier->refresh();
        $this->assertSame('kasir.baru', $cashier->username);
        $this->assertSame(Role::Admin, $cashier->role);
        $this->assertTrue(Hash::check('lama12345', $cashier->password));
    }

    public function test_admin_cannot_demote_themselves(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'username' => $admin->username,
            'role' => 'cashier',
        ])->assertSessionHasErrors('role');

        $this->assertSame(Role::Admin, $admin->fresh()->role);
    }
}
