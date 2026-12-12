<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_public_forgot_password_and_reset_routes_are_disabled(): void
    {
        $user = User::factory()->create();

        $this->get('/login')
            ->assertOk()
            ->assertSee('Forgot password?')
            ->assertSee('Need a password reset? Contact an Admin.');

        $this->get('/forgot-password')->assertNotFound();
        $this->post('/forgot-password', ['email' => $user->email])->assertNotFound();
        $this->get('/reset-password/fake-token')->assertNotFound();
        $this->post('/reset-password', [
            'token' => 'fake-token',
            'email' => $user->email,
            'password' => 'new-password',
            'password_confirmation' => 'new-password',
        ])->assertNotFound();
    }

    public function test_only_admins_can_reset_employee_passwords(): void
    {
        $admin = $this->makeUserWithRole('Admin');
        $manager = $this->makeUserWithRole('Manager');
        $cashier = $this->makeUserWithRole('Cashier');

        $this->actingAs($manager)->put("/users/{$cashier->id}", [
            'name' => $cashier->name,
            'username' => $cashier->username,
            'role' => 'Cashier',
            'password' => 'manager-reset-123',
            'password_confirmation' => 'manager-reset-123',
        ])->assertForbidden();

        $this->actingAs($admin)->put("/users/{$cashier->id}", [
            'name' => $cashier->name,
            'username' => $cashier->username,
            'role' => 'Cashier',
            'password' => 'admin-reset-123',
            'password_confirmation' => 'admin-reset-123',
        ])->assertRedirect('/users')->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('admin-reset-123', $cashier->fresh()->password));
    }
}
