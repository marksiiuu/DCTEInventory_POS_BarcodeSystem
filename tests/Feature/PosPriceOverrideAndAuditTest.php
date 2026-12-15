<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class PosPriceOverrideAndAuditTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_schema_has_price_override_warranty_audit_and_permission(): void
    {
        $this->assertTrue(Schema::hasColumns('sale_items', [
            'original_unit_price',
            'override_unit_price',
            'override_reason',
            'overridden_by',
            'final_price',
            'warranty_days',
            'warranty_start_date',
            'warranty_end_date',
        ]));
        $this->assertTrue(Schema::hasColumns('audit_logs', [
            'sale_id',
            'sale_item_id',
            'old_price',
            'new_price',
            'reason',
        ]));

        $this->makeUserWithRole('Cashier');
        $this->assertTrue(Permission::where('name', 'override price')->exists());
    }

    public function test_override_permission_is_enforced_across_ui_validation_and_checkout(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');
        $inventoryStaff = $this->makeUserWithRole('Inventory Staff');
        $product = $this->makeProduct(['selling_price' => 15000, 'quantity' => 5]);

        // Authorized cashier sees override controls (without fixed-amount discount inputs) and can validate override
        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Override Unit Price')
            ->assertSee('overridePriceModal')
            ->assertDontSee('Transaction Less')
            ->assertDontSee('id="discountInput"', false);

        $this->actingAs($cashier)->postJson('/pos/override-price', [
            'type' => 'product',
            'product_id' => $product->id,
            'new_unit_price' => 13500,
            'current_unit_price' => 15000,
            'reason' => 'Customer bundle negotiation',
        ])->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('override_unit_price', 13500);

        // Inventory staff is blocked from override endpoint
        $this->actingAs($inventoryStaff)->postJson('/pos/override-price', [
            'type' => 'product',
            'product_id' => $product->id,
            'new_unit_price' => 13500,
            'current_unit_price' => 15000,
            'reason' => 'Unauthorized attempt',
        ])->assertForbidden();
    }

    public function test_role_without_override_permission_hides_ui_and_blocks_override_and_checkout(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');
        $product = $this->makeProduct(['selling_price' => 15000, 'quantity' => 5]);

        $cashierRole = Role::findByName('Cashier');
        $cashierRole->revokePermissionTo('override price');
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $cashier = $cashier->fresh();

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertDontSee('id="overridePriceModal"', false)
            ->assertDontSee('Override Unit Price');

        $this->actingAs($cashier)->postJson('/pos/override-price', [
            'type' => 'product',
            'product_id' => $product->id,
            'new_unit_price' => 13500,
            'current_unit_price' => 15000,
            'reason' => 'Unauthorized cashier override',
        ])->assertForbidden();

        $this->actingAs($cashier)->postJson('/pos', [
            'customer_name' => 'Walk-in',
            'payment_method' => 'cash',
            'amount_paid' => 13500,
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 1,
                'override_unit_price' => 13500,
                'override_reason' => 'Unauthorized cashier override',
                'warranty_days' => 30,
            ]],
        ])->assertForbidden();
    }

    public function test_override_validation_and_warranty_days_validation(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');
        $product = $this->makeProduct(['selling_price' => 12000, 'quantity' => 5]);

        // Zero or negative price
        $this->actingAs($cashier)->postJson('/pos/override-price', [
            'type' => 'product',
            'product_id' => $product->id,
            'new_unit_price' => 0,
            'current_unit_price' => 12000,
            'reason' => 'Free promotional unit',
        ])->assertStatus(422);

        // Same as current price
        $this->actingAs($cashier)->postJson('/pos/override-price', [
            'type' => 'product',
            'product_id' => $product->id,
            'new_unit_price' => 12000,
            'current_unit_price' => 12000,
            'reason' => 'No actual price change',
        ])->assertStatus(422);

        // Short reason (< 5 chars)
        $this->actingAs($cashier)->postJson('/pos/override-price', [
            'type' => 'product',
            'product_id' => $product->id,
            'new_unit_price' => 11000,
            'current_unit_price' => 12000,
            'reason' => 'abcd',
        ])->assertStatus(422);

        // Checkout with missing override reason rejected
        $this->actingAs($cashier)->postJson('/pos', [
            'customer_name' => 'Walk-in',
            'payment_method' => 'cash',
            'amount_paid' => 11000,
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 1,
                'override_unit_price' => 11000,
                'override_reason' => null,
                'warranty_days' => 30,
            ]],
        ])->assertStatus(422);

        // Zero or fractional warranty_days rejected when provided
        foreach ([0, -5, 7.5] as $badWarranty) {
            $this->actingAs($cashier)->postJson('/pos', [
                'payment_method' => 'cash',
                'amount_paid' => 12000,
                'items' => [[
                    'product_id' => $product->id,
                    'quantity' => 1,
                    'warranty_days' => $badWarranty,
                ]],
            ])->assertStatus(422)->assertJsonValidationErrors('items.0.warranty_days');
        }
    }

    public function test_price_override_and_warranty_save_audit_log_and_preserve_historical_receipt(): void
    {
        Setting::setMany(['tax_rate' => '0']);

        $cashier = $this->makeUserWithRole('Cashier');
        $gpu = $this->makeProduct([
            'name' => 'RX 7800 XT',
            'selling_price' => 30000,
            'quantity' => 4,
        ]);

        // Pricing flow: original 30,000 x 2 = 60,000 -> override 25,000 x 2 = 50,000
        $res = $this->actingAs($cashier)->postJson('/pos', [
            'customer_name' => 'Maria Santos',
            'payment_method' => 'cash',
            'amount_paid' => 50000,
            'items' => [[
                'type' => 'product',
                'product_id' => $gpu->id,
                'quantity' => 2,
                'override_unit_price' => 25000,
                'override_reason' => 'Manager approved trade-in adjustment',
                'warranty_days' => 90,
            ]],
        ])->assertOk()
            ->assertJsonPath('subtotal', 50000)
            ->assertJsonPath('total', 50000);

        // Product catalog selling_price stays untouched during sale
        $this->assertEquals(30000.0, (float) $gpu->fresh()->selling_price);

        $sale = Sale::with('items')->findOrFail($res->json('sale_id'));
        $this->assertEquals(50000.0, (float) $sale->subtotal);
        $this->assertEquals(50000.0, (float) $sale->total);

        /** @var SaleItem $item */
        $item = $sale->items->first();
        $this->assertEquals(30000.0, (float) $item->original_unit_price);
        $this->assertEquals(25000.0, (float) $item->override_unit_price);
        $this->assertSame('Manager approved trade-in adjustment', $item->override_reason);
        $this->assertSame($cashier->id, $item->overridden_by);
        $this->assertEquals(50000.0, (float) $item->final_price);
        $this->assertEquals(50000.0, (float) $item->subtotal);
        $this->assertSame(90, $item->warranty_days);
        $this->assertSame(now()->startOfDay()->toDateString(), $item->warranty_start_date->toDateString());
        $this->assertSame(now()->startOfDay()->addDays(90)->toDateString(), $item->warranty_end_date->toDateString());
        $this->assertTrue($item->isWarrantyValid());

        // Audit log recorded for price_override
        $log = AuditLog::where('action', 'price_override')->where('sale_id', $sale->id)->first();
        $this->assertNotNull($log);
        $this->assertSame($cashier->id, $log->user_id);
        $this->assertSame($item->id, $log->sale_item_id);
        $this->assertEquals(30000.0, (float) $log->old_price);
        $this->assertEquals(25000.0, (float) $log->new_price);
        $this->assertSame('Manager approved trade-in adjustment', $log->reason);

        // Changing product selling_price later must NOT change historical sale or receipt
        $gpu->update(['selling_price' => 35000]);

        $receipt = $this->actingAs($cashier)->get("/sales/{$sale->id}")->assertOk();
        $receipt->assertSee('60,000.00')
            ->assertSee('Override: ₱25,000.00 each')
            ->assertSee('(₱50,000.00)')
            ->assertSee('Reason: Manager approved trade-in adjustment')
            ->assertSee('50,000.00')
            ->assertSee('Warranty: 90 Days')
            ->assertSee('Start: ' . now()->startOfDay()->format('M d, Y'))
            ->assertSee('Valid until ' . now()->startOfDay()->addDays(90)->format('M d, Y'))
            ->assertSee('font-size: 16px !important;', false)
            ->assertDontSee('<th>Less</th>', false);
    }

    public function test_receipt_line_without_override_omits_override_details_and_detects_expired_warranty(): void
    {
        Setting::setMany(['tax_rate' => '0']);

        $expired = new SaleItem([
            'warranty_days' => 30,
            'warranty_start_date' => now()->subDays(40)->toDateString(),
            'warranty_end_date' => now()->subDays(10)->toDateString(),
        ]);
        $this->assertFalse($expired->isWarrantyValid());

        $cashier = $this->makeUserWithRole('Cashier');
        $mouse = $this->makeProduct([
            'name' => 'Plain Gaming Mouse',
            'selling_price' => 1500,
            'quantity' => 5,
        ]);

        $res = $this->actingAs($cashier)->postJson('/pos', [
            'customer_name' => 'Walk-in',
            'payment_method' => 'cash',
            'amount_paid' => 1500,
            'items' => [[
                'type' => 'product',
                'product_id' => $mouse->id,
                'quantity' => 1,
                'warranty_days' => 30,
            ]],
        ])->assertOk();

        $receipt = $this->actingAs($cashier)->get('/sales/' . $res->json('sale_id'))->assertOk();
        $receipt->assertSee('Plain Gaming Mouse')
            ->assertSee('1,500.00')
            ->assertDontSee('Override:')
            ->assertDontSee('Reason:');

        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'price_override',
            'sale_id' => $res->json('sale_id'),
        ]);
    }

    public function test_audit_log_page_is_read_only_for_admin_and_manager_with_user_and_date_filters(): void
    {
        Setting::setMany(['tax_rate' => '0']);

        $admin = $this->makeUserWithRole('Admin');
        $manager = $this->makeUserWithRole('Manager');
        $cashier = $this->makeUserWithRole('Cashier');

        $itemA = $this->makeProduct(['name' => 'Part A', 'selling_price' => 5000, 'quantity' => 5]);
        $itemB = $this->makeProduct(['name' => 'Part B', 'selling_price' => 8000, 'quantity' => 5]);

        $sale1Id = $this->actingAs($cashier)->postJson('/pos', [
            'customer_name' => 'Alpha Client',
            'payment_method' => 'cash',
            'amount_paid' => 4500,
            'items' => [[
                'type' => 'product',
                'product_id' => $itemA->id,
                'quantity' => 1,
                'override_unit_price' => 4500,
                'override_reason' => 'Cashier price match',
                'warranty_days' => 30,
            ]],
        ])->assertOk()->json('sale_id');

        $this->actingAs($manager)->postJson('/pos', [
            'customer_name' => 'Beta Client',
            'payment_method' => 'cash',
            'amount_paid' => 7000,
            'items' => [[
                'type' => 'product',
                'product_id' => $itemB->id,
                'quantity' => 1,
                'override_unit_price' => 7000,
                'override_reason' => 'Manager cosmetic scuff adjustment',
                'warranty_days' => 30,
            ]],
        ])->assertOk();

        AuditLog::where('action', 'price_override')
            ->where('sale_id', $sale1Id)
            ->update(['created_at' => now()->subDays(5)]);

        $today = now()->toDateString();

        // Manager and Admin can access and filter by user and date range
        $this->actingAs($manager)->get('/audit-logs?user_id=' . $cashier->id)
            ->assertOk()
            ->assertSee('Cashier price match')
            ->assertDontSee('Manager cosmetic scuff adjustment');

        $this->actingAs($admin)->get("/audit-logs?from={$today}&to={$today}")
            ->assertOk()
            ->assertSee('Manager cosmetic scuff adjustment')
            ->assertDontSee('Cashier price match');

        // Cashier cannot view audit logs
        $this->actingAs($cashier)->get('/audit-logs')->assertForbidden();

        // Read-only: no mutation routes exist on /audit-logs
        $firstLog = AuditLog::where('action', 'price_override')->firstOrFail();
        $this->actingAs($admin)->delete("/audit-logs/{$firstLog->id}")->assertStatus(404);
        $this->actingAs($admin)->patch("/audit-logs/{$firstLog->id}", [])->assertStatus(404);
    }
}
