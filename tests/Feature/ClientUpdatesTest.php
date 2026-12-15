<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PcBundle;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class ClientUpdatesTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_existing_product_price_can_be_edited_with_validation_and_old_receipts_keep_their_price(): void
    {
        $admin = $this->makeUserWithRole('Admin');
        $cashier = $this->makeUserWithRole('Cashier');
        $product = $this->makeProduct([
            'name' => 'Editable Price GPU',
            'selling_price' => 15000,
            'quantity' => 5,
        ]);

        // Sell one unit at the original price.
        $res = $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 15000,
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ])->assertOk();

        $sale = Sale::findOrFail($res->json('sale_id'));

        $payload = [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'model' => $product->model,
            'condition' => 'brand_new',
            'barcodes' => [$product->barcode],
            'selling_price' => -1,
            'low_stock_threshold' => 5,
        ];

        // Negative prices are rejected.
        $this->actingAs($admin)->put("/inventory/{$product->id}", $payload)
            ->assertSessionHasErrors('selling_price');
        $this->assertEquals(15000.0, (float) $product->fresh()->selling_price);

        // Non-numeric prices are rejected.
        $payload['selling_price'] = 'not-a-number';
        $this->actingAs($admin)->put("/inventory/{$product->id}", $payload)
            ->assertSessionHasErrors('selling_price');
        $this->assertEquals(15000.0, (float) $product->fresh()->selling_price);

        // A valid price edit is saved.
        $payload['selling_price'] = 16500;
        $this->actingAs($admin)->put("/inventory/{$product->id}", $payload)
            ->assertRedirect("/inventory/{$product->id}")
            ->assertSessionHasNoErrors();
        $this->assertEquals(16500.0, (float) $product->fresh()->selling_price);

        // The old receipt keeps the price recorded when it was sold.
        $item = $sale->items()->firstOrFail();
        $this->assertEquals(15000.0, (float) $item->unit_price);
        $this->assertEquals(15000.0, (float) $item->subtotal);
        $this->assertEquals(15000.0, (float) $sale->fresh()->total);

        $this->actingAs($admin)->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('15,000.00')
            ->assertDontSee('16,500.00');
    }

    public function test_pos_price_override_recalculates_totals_keeps_master_price_and_shows_on_receipt(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');
        $product = $this->makeProduct([
            'name' => 'Override Monitor',
            'selling_price' => 10000,
            'quantity' => 5,
        ]);

        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('cart-price-input', false)
            ->assertSee('step="100"', false);

        $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 18000,
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 2,
                'unit_price' => 9000,
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $sale = Sale::latest('id')->firstOrFail();
        $item = $sale->items()->firstOrFail();

        $this->assertEquals(9000.0, (float) $item->unit_price);
        $this->assertEquals(10000.0, (float) $item->original_unit_price);
        $this->assertTrue($item->price_overridden);
        $this->assertEquals(18000.0, (float) $item->subtotal);
        $this->assertEquals(18000.0, (float) $sale->subtotal);
        $this->assertEquals(18000.0, (float) $sale->total);
        $this->assertEquals(0.0, (float) $sale->change_amount);

        // The master product price is not changed.
        $this->assertEquals(10000.0, (float) $product->fresh()->selling_price);

        // The receipt shows the overridden price and the original list price.
        $this->actingAs($cashier)->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('PRICE ADJUSTED')
            ->assertSee('9,000.00')
            ->assertSee('18,000.00')
            ->assertSee('10,000.00');

        // Negative overrides are rejected and no sale is saved.
        $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 1000,
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 1,
                'unit_price' => -5,
            ]],
        ])->assertStatus(422)->assertJsonValidationErrors('items.0.unit_price');

        $this->assertSame(1, Sale::count());
        $this->assertEquals(10000.0, (float) $product->fresh()->selling_price);
    }

    public function test_warranty_value_unit_is_stored_snapshotted_on_receipts_bundles_and_settings(): void
    {
        $this->travelTo('2026-12-15 10:00:00');

        $admin = $this->makeUserWithRole('Admin');
        $staff = $this->makeUserWithRole('Inventory Staff');
        $manager = $this->makeUserWithRole('Manager');
        $cashier = $this->makeUserWithRole('Cashier');
        $category = Category::firstOrCreate(['name' => 'Graphics Card']);
        $brand = Brand::firstOrCreate(['name' => 'NVIDIA']);

        // Settings store the default Brand New and Pre-Owned warranty.
        $this->actingAs($admin)->put('/settings', [
            'company_name' => 'DCTE',
            'currency_symbol' => '₱',
            'tax_rate' => 0,
            'low_stock_threshold' => 5,
            'default_warranty_brand_new_value' => 24,
            'default_warranty_brand_new_unit' => 'months',
            'default_warranty_pre_owned_value' => 7,
            'default_warranty_pre_owned_unit' => 'days',
        ])->assertRedirect('/settings')->assertSessionHasNoErrors();

        $this->assertSame('24', Setting::getValue('default_warranty_brand_new_value'));
        $this->assertSame('months', Setting::getValue('default_warranty_brand_new_unit'));
        $this->assertSame('7', Setting::getValue('default_warranty_pre_owned_value'));

        $this->actingAs($admin)->get('/settings')
            ->assertOk()
            ->assertSee('Default Brand New Warranty')
            ->assertSee('24 Months');

        // The product form pre-fills the brand new default and shows the unit selector.
        $this->actingAs($staff)->get('/inventory/create')
            ->assertOk()
            ->assertSee('name="warranty_value"', false)
            ->assertSee('name="warranty_unit"', false)
            ->assertSee('value="24"', false)
            ->assertSee('No Warranty');

        // Create a product with 12 Months warranty.
        $this->actingAs($staff)->post('/inventory', [
            'name' => 'Warranty RTX 4070',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'RTX4070-W',
            'condition' => 'brand_new',
            'barcodes' => [''],
            'selling_price' => 30000,
            'quantity' => 2,
            'warranty_value' => 12,
            'warranty_unit' => 'months',
            'warranty_terms' => '1 year parts and labor warranty',
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();

        $product = Product::where('name', 'Warranty RTX 4070')->firstOrFail();
        $this->assertSame(12, $product->warranty_value);
        $this->assertSame('months', $product->warranty_unit);
        $this->assertSame(360, $product->warranty_days);
        $this->assertSame('12 Months', $product->warranty_label);
        $this->assertSame('1 year parts and labor warranty', $product->warranty_terms);

        $updatePayload = [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'model' => $product->model,
            'condition' => 'brand_new',
            'barcodes' => [$product->barcode],
            'selling_price' => 30000,
            'low_stock_threshold' => 5,
            'warranty_value' => 999,
            'warranty_unit' => 'years',
        ];

        // A duration too large for the selected unit is rejected.
        $this->actingAs($staff)->put("/inventory/{$product->id}", $updatePayload)
            ->assertSessionHasErrors('warranty_value');
        $this->assertSame(12, $product->fresh()->warranty_value);

        $this->actingAs($staff)->get("/inventory/{$product->id}")
            ->assertOk()
            ->assertSee('12 Months')
            ->assertSee('1 year parts and labor warranty');

        // The edit form shows the saved value, unit, and quick preset buttons.
        $this->actingAs($staff)->get("/inventory/{$product->id}/edit")
            ->assertOk()
            ->assertSee('value="12"', false)
            ->assertSee('warranty-preset-btn', false)
            ->assertSee('aria-pressed="true"', false);

        // POS UI, POS JSON API, and barcode lookup expose read-only warranty info.
        $this->actingAs($cashier)->get('/pos')
            ->assertOk()
            ->assertSee('Warranty: 12 Months');

        $this->actingAs($cashier)->getJson('/pos/products?q=Warranty+RTX')
            ->assertOk()
            ->assertJsonPath('items.0.has_warranty', true)
            ->assertJsonPath('items.0.warranty_label', '12 Months')
            ->assertJsonPath('items.0.warranty_terms', '1 year parts and labor warranty');

        $this->actingAs($cashier)->getJson('/barcode-scanner/lookup?code=' . urlencode($product->product_code))
            ->assertOk()
            ->assertJsonPath('product.has_warranty', true)
            ->assertJsonPath('product.warranty_label', '12 Months')
            ->assertJsonPath('product.warranty_terms', '1 year parts and labor warranty');

        // POS snapshots the warranty label, days, and expiry on the sale item.
        $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 30000,
            'items' => [[
                'type' => 'product',
                'product_id' => $product->id,
                'quantity' => 1,
            ]],
        ])->assertOk();

        $sale = Sale::latest('id')->firstOrFail();
        $item = $sale->items()->firstOrFail();
        $this->assertSame(360, $item->warranty_days);
        $this->assertSame('12 Months', $item->warranty_label);
        $this->assertSame('1 year parts and labor warranty', $item->warranty_terms);
        $this->assertSame('2027-12-15', $item->warranty_expires_at->toDateString());

        $this->actingAs($cashier)->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('Warranty: 12 Months')
            ->assertSee('Valid until Dec 15, 2027')
            ->assertSee('1 year parts and labor warranty');

        // PC bundles carry their own warranty and snapshot it at POS checkout.
        $bundlePart = $this->makeProduct([
            'name' => 'Bundle CPU',
            'product_code' => 'DCTE-0900',
            'barcode' => '9990001000001',
            'quantity' => 3,
            'selling_price' => 5000,
        ]);

        $this->actingAs($manager)->post('/bundles', [
            'name' => 'Warranty Gaming Bundle',
            'condition' => 'brand_new',
            'selling_price' => 5000,
            'is_active' => 1,
            'warranty_value' => 1,
            'warranty_unit' => 'years',
            'warranty_terms' => '1 Year Store Warranty',
            'items' => [['product_id' => $bundlePart->id, 'quantity' => 1]],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $bundle = PcBundle::where('name', 'Warranty Gaming Bundle')->firstOrFail();
        $this->assertSame(1, $bundle->warranty_value);
        $this->assertSame('years', $bundle->warranty_unit);
        $this->assertSame(365, $bundle->warranty_days);
        $this->assertSame('1 Year', $bundle->warranty_label);

        $this->actingAs($manager)->get("/bundles/{$bundle->id}")
            ->assertOk()
            ->assertSee('1 Year')
            ->assertSee('1 Year Store Warranty');

        $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 5000,
            'items' => [[
                'type' => 'bundle',
                'bundle_id' => $bundle->id,
                'quantity' => 1,
            ]],
        ])->assertOk();

        $bundleSale = Sale::latest('id')->firstOrFail();
        $bundleItem = $bundleSale->items()->firstOrFail();
        $this->assertSame('1 Year', $bundleItem->warranty_label);
        $this->assertSame('1 Year Store Warranty', $bundleItem->warranty_terms);
        $this->assertSame('2027-12-15', $bundleItem->warranty_expires_at->toDateString());

        $this->actingAs($cashier)->get("/sales/{$bundleSale->id}")
            ->assertOk()
            ->assertSee('Warranty: 1 Year')
            ->assertSee('Valid until Dec 15, 2027');
    }

    public function test_search_escapes_percent_underscore_and_backslash_wildcards(): void
    {
        $cashier = $this->makeUserWithRole('Cashier');

        $this->makeProduct(['name' => 'Plain Keyboard', 'barcode' => '111111111111']);
        $this->makeProduct(['name' => '50% Off Mouse', 'barcode' => '222222222222']);
        $this->makeProduct(['name' => 'Gaming_Headset', 'barcode' => '333333333333']);
        $this->makeProduct(['name' => 'Cable \\ Adapter', 'barcode' => '444444444444']);

        PcBundle::create([
            'bundle_code' => 'BNDL-9001',
            'name' => '50% Promo Bundle',
            'condition' => 'brand_new',
            'selling_price' => 1000,
            'is_active' => true,
        ]);

        // "%" must match only records that contain a literal percent sign.
        $this->actingAs($cashier)->getJson('/pos/products?q=%25')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', '50% Off Mouse');

        // "_" must match only records that contain a literal underscore.
        $this->actingAs($cashier)->getJson('/pos/products?q=_')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Gaming_Headset');

        // "\" must match only records that contain a literal backslash.
        $this->actingAs($cashier)->getJson('/pos/products?q=%5C')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Cable \\ Adapter');

        $this->assertSame(1, Product::search('%')->count());
        $this->assertSame(0, Product::search('%%')->count());
        $this->assertSame(1, PcBundle::search('%')->count());
        $this->assertSame(0, PcBundle::search('_')->count());
    }

    public function test_sales_report_rejects_start_date_later_than_end_date_and_bounds_inputs(): void
    {
        $manager = $this->makeUserWithRole('Manager');

        $this->actingAs($manager)->get('/reports/sales?from=2026-12-15&to=2026-12-10')
            ->assertRedirect()
            ->assertSessionHasErrors('to');

        $this->actingAs($manager)->get('/reports/sales?from=not-a-date&to=2026-12-15')
            ->assertRedirect()
            ->assertSessionHasErrors('from');

        $this->actingAs($manager)->get('/reports/sales?from=2026-12-10&to=2026-12-15')
            ->assertOk()
            ->assertSee('id="reportFromDate"', false)
            ->assertSee('max="2026-12-15"', false)
            ->assertSee('id="reportToDate"', false)
            ->assertSee('min="2026-12-10"', false);

        $this->actingAs($manager)->get('/reports/sales?from=2026-12-10&to=2026-12-10')
            ->assertOk();

        $this->actingAs($manager)->get('/reports/sales?from=2026-12-10&to=2026-12-15&export=csv')
            ->assertOk();
    }

    public function test_inventory_report_includes_filtered_paginated_and_exportable_stock_movements(): void
    {
        $this->travelTo('2026-12-16 10:00:00');

        $staff = $this->makeUserWithRole('Inventory Staff', ['name' => 'Stock Clerk']);
        $stockService = app(\App\Services\StockService::class);
        $product = $this->makeProduct(['name' => 'Movement SSD', 'quantity' => 0]);

        $older = $stockService->stockIn($product, 10, 'Initial batch', $staff->id, now()->subDays(45));
        for ($i = 1; $i <= 11; $i++) {
            $stockService->stockIn($product, 2, "Restock #{$i}", $staff->id, now()->subDays(2));
        }
        $out = $stockService->stockOut($product, 5, 'Defective unit', $staff->id, now()->subDay());

        $this->actingAs($staff)->get('/reports/inventory')
            ->assertOk()
            ->assertSee('Stock Movements')
            ->assertSee('In: +22')
            ->assertSee('Out: -5')
            ->assertSee('Net: +17 (12)')
            ->assertSee($out->reference)
            ->assertDontSee($older->reference);

        // Filter by movement type and separate movements_page pagination.
        $this->actingAs($staff)->get('/reports/inventory?movement_type=out')
            ->assertOk()
            ->assertSee($out->reference)
            ->assertDontSee('Restock #1');

        $this->actingAs($staff)->get('/reports/inventory?movements_page=2')
            ->assertOk()
            ->assertSee('Restock #1');

        // Reject invalid date ranges.
        $this->actingAs($staff)->get('/reports/inventory?from=2026-12-16&to=2026-12-01')
            ->assertRedirect()
            ->assertSessionHasErrors('to');

        // CSV and PDF exports include stock movements cleanly.
        $csvRes = $this->actingAs($staff)->get('/reports/inventory?export=movements_csv&movement_type=out')
            ->assertOk();
        $csv = $csvRes->streamedContent();
        $this->assertStringContainsString('Reference', $csv);
        $this->assertStringContainsString($out->reference, $csv);
        $this->assertStringNotContainsString('Restock #1', $csv);

        $pdfRes = $this->actingAs($staff)->get('/reports/inventory?export=pdf')->assertOk();
        $pdfRes->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());
    }
}
