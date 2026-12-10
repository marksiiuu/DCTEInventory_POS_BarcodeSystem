<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductSerial;
use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class SecurityPosArchiveAndAuditTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_audit_logs_drop_ip_address_and_record_inventory_and_stock_events(): void
    {
        $this->assertFalse(Schema::hasColumn('audit_logs', 'ip_address'));

        $admin = $this->makeUserWithRole('Admin');
        $category = Category::firstOrCreate(['name' => 'Storage']);
        $brand = Brand::firstOrCreate(['name' => 'Samsung']);

        $this->actingAs($admin)->post('/inventory', [
            'name' => 'Audit SSD',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => '990-EVO',
            'barcodes' => [''],
            'selling_price' => 4500,
            'quantity' => 5,
        ])->assertRedirect('/inventory');

        $product = Product::where('name', 'Audit SSD')->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['module' => 'Inventory', 'action' => 'created']);

        $this->actingAs($admin)->put("/inventory/{$product->id}", [
            'name' => 'Audit SSD',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => '990-EVO',
            'barcodes' => [''],
            'selling_price' => 4999,
            'low_stock_threshold' => 5,
        ])->assertRedirect("/inventory/{$product->id}");

        $this->assertTrue(
            AuditLog::where('module', 'Inventory')
                ->where('action', 'updated')
                ->where('description', 'like', '%4,500.00 → 4,999.00%')
                ->exists()
        );

        $this->actingAs($admin)->post('/stock', [
            'type' => 'in',
            'product_id' => $product->id,
            'quantity' => 3,
            'reason' => 'Purchase / restock',
        ])->assertRedirect('/stock');

        $this->assertDatabaseHas('audit_logs', ['module' => 'Stock Management', 'action' => 'in']);

        $this->actingAs($admin)->delete("/inventory/{$product->id}")->assertRedirect('/inventory');
        $this->assertDatabaseHas('audit_logs', ['module' => 'Inventory', 'action' => 'archived']);

        $this->actingAs($admin)->get('/audit-logs')
            ->assertOk()
            ->assertDontSee('IP Address')
            ->assertSee('Audit SSD');
    }

    public function test_inventory_recently_added_filter_and_archive_restore_flow(): void
    {
        $manager = $this->makeUserWithRole('Manager');
        $old = $this->makeProduct(['name' => 'Old Legacy GPU']);
        $old->forceFill(['created_at' => now()->subDays(14)])->saveQuietly();

        $fresh = $this->makeProduct(['name' => 'Brand New GPU']);
        $unused = $this->makeProduct(['name' => 'Unused Draft Case', 'quantity' => 0]);

        $this->actingAs($manager)->get('/inventory?added=7d')
            ->assertOk()
            ->assertSee('Brand New GPU')
            ->assertDontSee('Old Legacy GPU');

        // Archive both
        $this->actingAs($manager)->delete("/inventory/{$fresh->id}")->assertRedirect('/inventory');
        $this->actingAs($manager)->delete("/inventory/{$unused->id}")->assertRedirect('/inventory');
        $this->assertSoftDeleted('products', ['id' => $fresh->id]);

        // Archived filter shows archived items
        $this->actingAs($manager)->get('/inventory?status=archived')
            ->assertOk()
            ->assertSee('Brand New GPU')
            ->assertSee('Restore');

        // Restore archived item
        $this->actingAs($manager)->post("/inventory/{$fresh->id}/restore")
            ->assertRedirect('/inventory?status=archived');
        $this->assertNotSoftDeleted('products', ['id' => $fresh->id]);

        // Cannot permanently delete if product has movements
        $unused->restore();
        app(\App\Services\StockService::class)->stockIn($unused, 1, 'Initial stock');
        $unused->delete();
        $this->actingAs($manager)->delete("/inventory/{$unused->id}/force")
            ->assertRedirect('/inventory?status=archived')
            ->assertSessionHas('error');
        $this->assertSoftDeleted('products', ['id' => $unused->id]);

        // Unused archived product with zero history can be permanently deleted
        $cleanUnused = $this->makeProduct(['name' => 'Clean Unused']);
        $cleanUnused->delete();
        $this->actingAs($manager)->delete("/inventory/{$cleanUnused->id}/force")
            ->assertRedirect('/inventory?status=archived')
            ->assertSessionHas('success');
        $this->assertDatabaseMissing('products', ['id' => $cleanUnused->id]);
    }

    public function test_pos_multi_serial_validation_review_modal_and_catalog_endpoint(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');
        $product = $this->makeProduct(['name' => 'GPU Serial Test', 'quantity' => 3, 'selling_price' => 10000]);
        ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'SN-POS-1', 'status' => 'in_stock']);
        ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'SN-POS-2', 'status' => 'in_stock']);
        ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'SN-SOLD-X', 'status' => 'sold']);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('checkoutConfirmModal', false)
            ->assertSee('confirmCheckoutBtn', false)
            ->assertSee('Review &amp; Confirm Sale', false);

        $this->actingAs($cashier)->getJson('/pos/products?q=GPU+Serial')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'GPU Serial Test');

        // Reject already-sold serial
        $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 10000,
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 1,
                'serial_numbers' => ['SN-SOLD-X'],
            ]],
        ])->assertStatus(422);

        // Complete sale with 2 serials for quantity=2
        $res = $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 20000,
            'notes' => 'Customer checked seals',
            'items' => [[
                'product_id' => $product->id,
                'quantity' => 2,
                'serial_numbers' => ['SN-POS-1', 'SN-POS-2'],
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $sale = Sale::findOrFail($res->json('sale_id'));
        $this->assertSame(1, $product->fresh()->quantity);
        $this->assertDatabaseHas('product_serials', ['serial_number' => 'SN-POS-1', 'status' => 'sold']);
        $this->assertDatabaseHas('product_serials', ['serial_number' => 'SN-POS-2', 'status' => 'sold']);
        $this->assertSame(2, $sale->items()->count());

        // Cashier cannot void sale; Manager can even after product is archived
        $this->actingAs($cashier)->post("/sales/{$sale->id}/void", ['void_reason' => 'Test'])->assertForbidden();

        $product->delete();
        $manager = $this->makeUserWithRole('Manager');
        $this->actingAs($manager)->post("/sales/{$sale->id}/void", [
            'void_reason' => 'Customer returned',
        ])->assertRedirect("/sales/{$sale->id}")->assertSessionHas('success');

        $this->assertSame(3, $product->fresh()->quantity);
        $this->assertDatabaseHas('product_serials', ['serial_number' => 'SN-POS-1', 'status' => 'in_stock']);
        $this->assertDatabaseHas('product_serials', ['serial_number' => 'SN-POS-2', 'status' => 'in_stock']);
    }

    public function test_settings_currency_and_low_stock_threshold_apply_and_product_codes_do_not_collide(): void
    {
        Setting::setMany([
            'currency_symbol' => '$',
            'low_stock_threshold' => '9',
        ]);

        $staff = $this->makeUserWithRole('Inventory Staff');
        $category = Category::firstOrCreate(['name' => 'Processor']);
        $brand = Brand::firstOrCreate(['name' => 'AMD']);

        // Existing product with higher code suffix than max(id)
        $this->makeProduct(['product_code' => 'DCTE-0050', 'selling_price' => 250, 'barcode' => '036000291452']);

        $this->actingAs($staff)->post('/inventory', [
            'name' => 'Currency Test CPU',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'C1',
            'barcodes' => [''],
            'selling_price' => 300,
            'quantity' => 5,
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();

        $created = Product::where('name', 'Currency Test CPU')->firstOrFail();
        $this->assertSame('DCTE-0051', $created->product_code);
        $this->assertSame(9, $created->low_stock_threshold);

        $this->actingAs($staff)->get('/inventory')->assertOk()->assertSee('$300.00');
        $this->actingAs($staff)->get("/inventory/{$created->id}")->assertOk()->assertSee('$300.00');
        $this->actingAs($staff)->get('/barcode-scanner?code=036000291452')->assertOk()->assertSee('$250.00');
    }

    public function test_pos_in_stock_filter_profile_layout_and_sidebar_branch_name(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');

        Setting::setMany([
            'branch_name' => 'Davao Main Branch',
        ]);

        $this->makeProduct([
            'name' => 'Available SSD Drive',
            'quantity' => 5,
        ]);
        $this->makeProduct([
            'name' => 'Sold Out SSD Drive',
            'quantity' => 0,
        ]);

        $this->actingAs($cashier)->getJson('/pos/products?q=SSD+Drive')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Available SSD Drive');

        $this->actingAs($cashier)->getJson('/pos/products?q=SSD+Drive&in_stock=0')
            ->assertOk()
            ->assertJsonPath('total', 2);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('id="inStockOnly" autocomplete="off" checked', false)
            ->assertSee('Available SSD Drive')
            ->assertDontSee('Sold Out SSD Drive')
            ->assertSee('Davao Main Branch')
            ->assertDontSee('Online');

        $this->actingAs($cashier)->get('/profile')
            ->assertOk()
            ->assertSee('My Profile')
            ->assertSee('Profile Information');
    }
}
