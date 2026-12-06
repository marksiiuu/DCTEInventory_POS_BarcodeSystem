<?php

namespace Tests\Feature;

use App\Models\ProductSerial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class AdminAndUpcWorkflowTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_only_admin_can_access_audit_logs_users_and_settings(): void
    {
        Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => 'Cashier', 'guard_name' => 'web']);

        $admin = User::factory()->create();
        $admin->assignRole('Admin');

        $staff = User::factory()->create();
        $staff->assignRole('Cashier');

        $noRole = User::factory()->create();

        foreach (['/audit-logs', '/users', '/settings'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
            $this->actingAs($staff)->get($path)->assertForbidden();
            $this->actingAs($noRole)->get($path)->assertForbidden();
        }

        // Non-admin staff can still access operational modules without role restrictions
        foreach (['/dashboard', '/inventory', '/stock', '/pos', '/sales', '/barcode-scanner'] as $path) {
            $this->actingAs($staff)->get($path)->assertOk();
            $this->actingAs($noRole)->get($path)->assertOk();
        }

        $this->actingAs($staff)->get('/dashboard')->assertDontSee('Audit Logs')->assertDontSee('User Management');
        $this->actingAs($admin)->get('/dashboard')->assertSee('Audit Logs')->assertSee('User Management');
    }

    public function test_stock_in_can_register_multiple_serial_numbers(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['quantity' => 5]);

        $this->actingAs($user)->post('/stock', [
            'type' => 'in',
            'product_id' => $product->id,
            'quantity' => 2,
            'reason' => 'Purchase / restock',
            'serial_numbers' => "SN-ADD-01\nSN-ADD-02",
        ])->assertRedirect('/stock')->assertSessionHasNoErrors();

        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertDatabaseHas('product_serials', ['product_id' => $product->id, 'serial_number' => 'SN-ADD-01', 'status' => 'in_stock']);
        $this->assertDatabaseHas('product_serials', ['product_id' => $product->id, 'serial_number' => 'SN-ADD-02', 'status' => 'in_stock']);
    }

    public function test_stock_in_rejects_duplicate_serial_numbers_and_does_not_change_stock(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['quantity' => 5]);
        ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'SN-DUP-01']);

        $this->actingAs($user)->from('/stock/create')->post('/stock', [
            'type' => 'in',
            'product_id' => $product->id,
            'quantity' => 1,
            'reason' => 'Purchase / restock',
            'serial_numbers' => 'SN-DUP-01',
        ])->assertRedirect('/stock/create')->assertSessionHasErrors('serial_numbers');

        $this->assertSame(5, $product->fresh()->quantity);
    }

    public function test_serial_number_can_be_added_from_product_details_page(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct();

        $this->actingAs($user)->post("/inventory/{$product->id}/serials", [
            'serial_number' => 'SN-DETAIL-99',
        ])->assertRedirect("/inventory/{$product->id}")->assertSessionHas('success');

        $this->assertDatabaseHas('product_serials', [
            'product_id' => $product->id,
            'serial_number' => 'SN-DETAIL-99',
            'status' => 'in_stock',
        ]);
    }

    public function test_create_product_prefills_upc_from_query_string(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/inventory/create?barcode=880609000001')
            ->assertOk()
            ->assertSee('value="880609000001"', false);
    }
}
