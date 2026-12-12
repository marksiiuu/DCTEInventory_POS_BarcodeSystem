<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\PcBundle;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class BundleAndPreOwnedTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_pre_owned_products_are_stored_and_listed_separately_from_brand_new(): void
    {
        $staff = $this->makeUserWithRole('Inventory Staff');
        $cashier = $this->makeUserWithRole('Cashier');
        $category = Category::firstOrCreate(['name' => 'Graphics Card']);
        $brand = Brand::firstOrCreate(['name' => 'ASUS']);

        // Form asks whether product is brand new or pre-owned
        $this->actingAs($staff)->get('/inventory/create')
            ->assertOk()
            ->assertSee('Is this product Brand New or Pre-Owned / Trade-In?', false);

        // Creating a Brand New item redirects to /inventory
        $this->actingAs($staff)->post('/inventory', [
            'name' => 'Brand New RTX 4060',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'DUAL-4060',
            'condition' => 'brand_new',
            'barcodes' => [''],
            'selling_price' => 22000,
            'quantity' => 3,
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();

        // Creating a Pre-Owned / Trade-In item redirects to /pre-owned
        $this->actingAs($staff)->post('/inventory', [
            'name' => 'Pre-Owned RTX 3060',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'TUF-3060',
            'condition' => 'pre_owned',
            'condition_notes' => 'Trade-in GPU, tested good',
            'barcodes' => [''],
            'selling_price' => 12500,
            'quantity' => 2,
        ])->assertRedirect('/pre-owned')->assertSessionHasNoErrors();

        // Cashiers cannot access pre-owned management page
        $this->actingAs($cashier)->get('/pre-owned')->assertForbidden();

        // Brand New Inventory shows only brand_new; Pre-Owned page shows only pre_owned
        $this->actingAs($staff)->get('/inventory')
            ->assertOk()
            ->assertSee('Brand New RTX 4060')
            ->assertDontSee('Pre-Owned RTX 3060');

        $this->actingAs($staff)->get('/pre-owned')
            ->assertOk()
            ->assertSee('Pre-Owned RTX 3060')
            ->assertSee('Trade-in GPU, tested good')
            ->assertDontSee('Brand New RTX 4060');

        // POS scope filters distinguish Brand New vs Pre-Owned cleanly
        $this->actingAs($cashier)->getJson('/pos/products?scope=pre_owned')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Pre-Owned RTX 3060')
            ->assertJsonPath('items.0.is_pre_owned', true);

        $this->actingAs($cashier)->getJson('/pos/products?scope=brand_new')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Brand New RTX 4060');
    }

    public function test_pc_bundles_calculate_dynamic_stock_deduct_components_at_pos_and_restore_on_void(): void
    {
        $manager = $this->makeUserWithRole('Manager');
        $cashier = $this->makeUserWithRole('Cashier');

        $cpu = $this->makeProduct(['name' => 'Ryzen 5 5600', 'quantity' => 4, 'selling_price' => 6500]);
        $ram = $this->makeProduct(['name' => 'DDR4 8GB Stick', 'quantity' => 5, 'selling_price' => 1400]);

        $this->actingAs($cashier)->get('/bundles')->assertForbidden();

        $this->actingAs($manager)->get('/bundles/create')
            ->assertOk()
            ->assertSee('bundlePriceAutoBtn', false)
            ->assertSee('component-search', false)
            ->assertSee('bundle-combo-menu', false);

        $this->actingAs($manager)->post('/bundles', [
            'name' => 'Entry Ryzen 5 + 16GB Bundle',
            'condition' => 'brand_new',
            'selling_price' => 8900,
            'is_active' => 1,
            'description' => '1x CPU + 2x RAM sticks',
            'items' => [
                ['product_id' => $cpu->id, 'quantity' => 1],
                ['product_id' => $ram->id, 'quantity' => 2],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $bundle = PcBundle::where('name', 'Entry Ryzen 5 + 16GB Bundle')->firstOrFail();

        // CPU allows 4 sets, 5 RAM sticks with 2/bundle allows floor(5/2) = 2 buildable bundles
        $this->assertSame(2, $bundle->available_quantity);
        $this->assertEquals(6500 + 2800, $bundle->component_retail_total);

        // POS bundle catalog endpoint lists buildable quantity = 2
        $this->actingAs($cashier)->getJson('/pos/products?scope=bundles')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.name', 'Entry Ryzen 5 + 16GB Bundle')
            ->assertJsonPath('items.0.quantity', 2);

        // Selling 3 bundles exceeds available RAM (needs 6 RAM sticks, only 5 on hand) -> rejected atomically
        $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 26700,
            'items' => [[
                'type' => 'bundle',
                'bundle_id' => $bundle->id,
                'quantity' => 3,
            ]],
        ])->assertStatus(422);
        $this->assertSame(4, $cpu->fresh()->quantity);
        $this->assertSame(5, $ram->fresh()->quantity);

        // Selling 2 bundles succeeds and deducts 2 CPUs + 4 RAM sticks
        $res = $this->actingAs($cashier)->postJson('/pos', [
            'payment_method' => 'cash',
            'amount_paid' => 18000,
            'items' => [[
                'type' => 'bundle',
                'bundle_id' => $bundle->id,
                'quantity' => 2,
            ]],
        ])->assertOk()->assertJsonPath('success', true);

        $sale = Sale::findOrFail($res->json('sale_id'));
        $this->assertSame(2, $cpu->fresh()->quantity);
        $this->assertSame(1, $ram->fresh()->quantity);
        $this->assertSame(0, $bundle->fresh()->available_quantity);

        // Receipt displays PC BUNDLE badge & included component breakdown
        $this->actingAs($cashier)->get("/sales/{$sale->id}")
            ->assertOk()
            ->assertSee('PC BUNDLE')
            ->assertSee('2x Ryzen 5 5600')
            ->assertSee('4x DDR4 8GB Stick');

        // Voiding restores both component quantities cleanly
        $this->actingAs($manager)->post("/sales/{$sale->id}/void", [
            'void_reason' => 'Customer cancelled build',
        ])->assertRedirect("/sales/{$sale->id}");

        $this->assertSame(4, $cpu->fresh()->quantity);
        $this->assertSame(5, $ram->fresh()->quantity);
        $this->assertSame(2, $bundle->fresh()->available_quantity);
    }
}
