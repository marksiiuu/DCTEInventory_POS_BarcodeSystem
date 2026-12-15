<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class AdminAndUpcWorkflowTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_role_permissions_are_enforced_across_routes(): void
    {
        $admin = $this->makeUserWithRole('Admin');
        $manager = $this->makeUserWithRole('Manager');
        $cashier = $this->makeUserWithRole('Cashier');
        $inventoryStaff = $this->makeUserWithRole('Inventory Staff');
        $noRole = User::factory()->create();

        // Audit logs: Admin and Manager only
        $this->actingAs($admin)->get('/audit-logs')->assertOk();
        $this->actingAs($manager)->get('/audit-logs')->assertOk();
        $this->actingAs($cashier)->get('/audit-logs')->assertForbidden();
        $this->actingAs($inventoryStaff)->get('/audit-logs')->assertForbidden();
        $this->actingAs($noRole)->get('/audit-logs')->assertForbidden();

        // Admin-only routes
        foreach (['/users', '/settings'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
            $this->actingAs($manager)->get($path)->assertForbidden();
            $this->actingAs($cashier)->get($path)->assertForbidden();
            $this->actingAs($inventoryStaff)->get($path)->assertForbidden();
            $this->actingAs($noRole)->get($path)->assertForbidden();
        }

        // POS & Sales routes: Admin, Manager, Cashier
        foreach (['/pos', '/sales'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
            $this->actingAs($manager)->get($path)->assertOk();
            $this->actingAs($cashier)->get($path)->assertOk();
            $this->actingAs($inventoryStaff)->get($path)->assertForbidden();
            $this->actingAs($noRole)->get($path)->assertForbidden();
        }

        // Inventory & Stock routes: Admin, Manager, Inventory Staff
        foreach (['/inventory', '/stock', '/reports/inventory'] as $path) {
            $this->actingAs($admin)->get($path)->assertOk();
            $this->actingAs($manager)->get($path)->assertOk();
            $this->actingAs($inventoryStaff)->get($path)->assertOk();
            $this->actingAs($cashier)->get($path)->assertForbidden();
            $this->actingAs($noRole)->get($path)->assertForbidden();
        }

        // Sales Reports: Admin & Manager only
        $this->actingAs($admin)->get('/reports/sales')->assertOk();
        $this->actingAs($manager)->get('/reports/sales')->assertOk();
        $this->actingAs($cashier)->get('/reports/sales')->assertForbidden();
        $this->actingAs($inventoryStaff)->get('/reports/sales')->assertForbidden();

        // Shared staff routes: Dashboard & Barcode Scanner
        foreach (['/dashboard', '/barcode-scanner'] as $path) {
            $this->actingAs($cashier)->get($path)->assertOk();
            $this->actingAs($inventoryStaff)->get($path)->assertOk();
            $this->actingAs($noRole)->get($path)->assertForbidden();
        }

        $this->actingAs($cashier)->get('/dashboard')
            ->assertDontSee('Audit Logs')
            ->assertDontSee('User Management')
            ->assertDontSee('Inventory Management');
        $this->actingAs($admin)->get('/dashboard')
            ->assertSee('Audit Logs')
            ->assertSee('User Management');
    }

    public function test_serial_numbers_are_removed_from_schema_and_inventory_routes(): void
    {
        $user = $this->makeUserWithRole('Inventory Staff');
        $product = $this->makeProduct();

        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasTable('product_serials'));
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('sale_items', 'serial_number'));

        $this->actingAs($user)->get('/inventory')->assertOk()->assertDontSee('<th>Serials</th>', false);
        $this->actingAs($user)->get("/inventory/{$product->id}")->assertOk()->assertDontSee('Serial Numbers');
    }

    public function test_create_product_prefills_upc_from_query_string(): void
    {
        $user = $this->makeUserWithRole('Inventory Staff');

        $this->actingAs($user)->get('/inventory/create?barcode=880609000001')
            ->assertOk()
            ->assertSee('value="880609000001"', false);
    }

    public function test_usb_scanner_badge_starts_disconnected_until_connected(): void
    {
        $user = $this->makeUserWithRole('Manager');

        foreach (['/inventory', '/pos'] as $path) {
            $this->actingAs($user)->get($path)
                ->assertOk()
                ->assertSee('data-usb-scanner-badge', false)
                ->assertSee('USB Scanner Not Connected')
                ->assertDontSee('USB Scanner Ready');
        }
    }

    public function test_product_can_be_created_without_barcode_and_without_purchase_price(): void
    {
        $user = $this->makeUserWithRole('Inventory Staff');
        $category = \App\Models\Category::firstOrCreate(['name' => 'Graphics Card']);
        $brand = \App\Models\Brand::firstOrCreate(['name' => 'ASUS']);

        $this->actingAs($user)->post('/inventory', [
            'name' => 'No Barcode GPU',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'RTX-5070',
            'barcodes' => [''],
            'selling_price' => 52995,
            'quantity' => 2,
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();

        $product = \App\Models\Product::where('name', 'No Barcode GPU')->firstOrFail();
        $this->assertNull($product->barcode);
        $this->assertSame(0, $product->barcodes()->count());
        $this->assertEquals(52995.0, (float) $product->selling_price);
        $this->assertFalse(\Illuminate\Support\Facades\Schema::hasColumn('products', 'purchase_price'));

        $this->actingAs($user)->get('/inventory')->assertOk()->assertSee('No Barcode GPU');
        $this->actingAs($user)->get("/inventory/{$product->id}")->assertOk()->assertSee('No barcode assigned');
    }

    public function test_inventory_report_paginates_restock_alerts(): void
    {
        $user = $this->makeUserWithRole('Inventory Staff');
        for ($i = 1; $i <= 14; $i++) {
            $this->makeProduct(['name' => sprintf('Low Item %02d', $i), 'quantity' => 1]);
        }

        $this->actingAs($user)->get('/reports/inventory')
            ->assertOk()
            ->assertSee('14 items')
            ->assertSee('Low Item 01')
            ->assertDontSee('Low Item 14');

        $this->actingAs($user)->get('/reports/inventory?page=2')
            ->assertOk()
            ->assertSee('Low Item 14');
    }
}
