<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use App\Models\{AuditLog, Brand, Category, Product, Sale, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserArchiveAndProfileSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function makeUserWithRole(string $roleName, array $overrides = []): User
    {
        foreach (array_keys(UserController::ROLES) as $role) {
            Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
        }

        $user = User::factory()->create(array_merge([
            'password' => Hash::make('password123'),
        ], $overrides));
        $user->assignRole($roleName);

        return $user;
    }

    public function test_non_admin_employees_cannot_delete_their_own_accounts_via_profile(): void
    {
        foreach (['Manager', 'Cashier', 'Inventory Staff'] as $role) {
            $employee = $this->makeUserWithRole($role);

            $this->actingAs($employee)
                ->get('/profile')
                ->assertOk()
                ->assertDontSee('Delete Account')
                ->assertDontSee('confirmUserDeletionModal');

            $this->actingAs($employee)
                ->delete('/profile', ['password' => 'password123'])
                ->assertMethodNotAllowed();

            $this->assertNotNull($employee->fresh());
            $this->assertNull($employee->fresh()->deleted_at);
        }
    }

    public function test_admin_can_archive_restore_and_preserve_history_for_employees(): void
    {
        $admin = $this->makeUserWithRole('Admin', ['username' => 'admin_one']);
        $cashier = $this->makeUserWithRole('Cashier', [
            'name' => 'Maria Cashier',
            'username' => 'maria_pos',
            'remember_token' => 'existing-remember-token',
        ]);

        // Cashier records a sale before being archived
        $category = Category::create(['name' => 'Processors']);
        $brand = Brand::create(['name' => 'AMD']);
        $product = Product::create([
            'product_code' => 'DCTE-9001',
            'name' => 'Ryzen 5 5600',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'R5-5600',
            'selling_price' => 6500,
            'quantity' => 5,
            'low_stock_threshold' => 2,
        ]);

        $this->actingAs($cashier)->post('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 6500,
            'items' => [['type' => 'product', 'product_id' => $product->id, 'quantity' => 1]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $sale = Sale::latest('id')->firstOrFail();

        // Non-Admin cannot archive/restore/force-delete employees
        $this->actingAs($cashier)->delete("/users/{$admin->id}")->assertForbidden();
        $this->actingAs($cashier)->post("/users/{$admin->id}/restore")->assertForbidden();
        $this->actingAs($cashier)->delete("/users/{$admin->id}/force")->assertForbidden();

        // Admin cannot archive self or demote last Admin
        $this->actingAs($admin)->delete("/users/{$admin->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('error');
        $this->actingAs($admin)->put("/users/{$admin->id}", [
            'name' => $admin->name,
            'username' => $admin->username,
            'role' => 'Cashier',
        ])->assertRedirect('/users')->assertSessionHas('error');

        // Admin archives cashier
        $this->actingAs($admin)->delete("/users/{$cashier->id}")
            ->assertRedirect('/users')
            ->assertSessionHas('success');

        $this->assertSoftDeleted('users', ['id' => $cashier->id]);
        $archivedCashier = User::withTrashed()->findOrFail($cashier->id);
        $this->assertNull($archivedCashier->remember_token);

        $this->assertDatabaseHas('audit_logs', [
            'module' => 'User Management',
            'action' => 'archived',
            'description' => 'Archived employee Maria Cashier (@maria_pos)',
        ]);

        // Archived user cannot log in
        auth()->logout();
        $this->post('/login', [
            'username' => 'maria_pos',
            'password' => 'password123',
        ])->assertSessionHasErrors('username');
        $this->assertGuest();

        // Sale receipt & audit logs still attribute archived employee's name
        $this->assertSame('Maria Cashier', $sale->fresh()->user->name);
        $this->actingAs($admin)->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('Maria Cashier');

        // Active list hides archived user; Archived view lists them
        $this->actingAs($admin)->get('/users')
            ->assertOk()
            ->assertDontSee('@maria_pos')
            ->assertSee('Archived (1)');

        $this->actingAs($admin)->get('/users?status=archived')
            ->assertOk()
            ->assertSee('@maria_pos')
            ->assertSee('Restore');

        // Cannot permanently delete archived user who has sales/audit history
        $this->actingAs($admin)->delete("/users/{$cashier->id}/force")
            ->assertRedirect('/users?status=archived')
            ->assertSessionHas('error');
        $this->assertSoftDeleted('users', ['id' => $cashier->id]);

        // Admin restores cashier; login works again
        $this->actingAs($admin)->post("/users/{$cashier->id}/restore")
            ->assertRedirect('/users?status=archived')
            ->assertSessionHas('success');

        $this->assertNull($cashier->fresh()->deleted_at);
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'User Management',
            'action' => 'restored',
            'description' => 'Restored employee Maria Cashier (@maria_pos) from archive',
        ]);

        auth()->logout();
        $this->post('/login', [
            'username' => 'maria_pos',
            'password' => 'password123',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($cashier);
    }

    public function test_admin_can_permanently_delete_archived_employee_without_history(): void
    {
        $admin = $this->makeUserWithRole('Admin');
        $unused = $this->makeUserWithRole('Inventory Staff', [
            'name' => 'Unused Temp',
            'username' => 'unused_temp',
        ]);

        $this->actingAs($admin)->delete("/users/{$unused->id}")->assertRedirect('/users');
        $this->assertSoftDeleted('users', ['id' => $unused->id]);

        $this->actingAs($admin)->delete("/users/{$unused->id}/force")
            ->assertRedirect('/users?status=archived')
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('users', ['id' => $unused->id]);
        $this->assertDatabaseHas('audit_logs', [
            'module' => 'User Management',
            'action' => 'deleted',
            'description' => 'Permanently deleted employee Unused Temp (@unused_temp)',
        ]);
    }
}
