<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Services\BarcodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class MultiBarcodeTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_barcode_service_auto_detects_ean_upc_and_custom_formats(): void
    {
        $this->assertSame(BarcodeService::TYPE_EAN_13, BarcodeService::detectType('4006381333931'));
        $this->assertSame(BarcodeService::TYPE_UPC_A, BarcodeService::detectType('036000291452'));
        $this->assertSame(BarcodeService::TYPE_EAN_8, BarcodeService::detectType('96385074'));
        $this->assertSame(BarcodeService::TYPE_UPC_E, BarcodeService::detectType('04252614'));
        $this->assertSame(BarcodeService::TYPE_CUSTOM, BarcodeService::detectType('SKU-ABC-123'));
        $this->assertSame(BarcodeService::TYPE_CUSTOM, BarcodeService::detectType('9990001'));

        $this->assertTrue(BarcodeService::hasValidCheckDigit('4006381333931'));
        $this->assertTrue(BarcodeService::hasValidCheckDigit('036000291452'));
        $this->assertTrue(BarcodeService::hasValidCheckDigit('96385074'));
        $this->assertTrue(BarcodeService::hasValidCheckDigit('04252614'));
        $this->assertFalse(BarcodeService::hasValidCheckDigit('4006381333932'));
        $this->assertFalse(BarcodeService::hasValidCheckDigit('036000291459'));
        $this->assertNull(BarcodeService::hasValidCheckDigit('SKU-ABC-123'));

        $this->assertSame(['036000291452', '0036000291452'], BarcodeService::lookupCandidates('036000291452'));
        $this->assertSame(['0036000291452', '036000291452'], BarcodeService::lookupCandidates('0036000291452'));
    }

    public function test_product_can_be_created_with_both_upc_and_ean_barcodes_auto_detected(): void
    {
        $user = User::factory()->create();
        $category = Category::firstOrCreate(['name' => 'Processor']);
        $brand = Brand::firstOrCreate(['name' => 'AMD']);

        $this->actingAs($user)->post('/inventory', [
            'name' => 'Dual Barcode CPU',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'R5-5600',
            'barcodes' => ['036000291452', '4006381333931'],
            'purchase_price' => 5000,
            'selling_price' => 6500,
            'quantity' => 5,
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();

        $product = Product::where('name', 'Dual Barcode CPU')->firstOrFail();

        $this->assertSame('036000291452', $product->barcode);
        $this->assertDatabaseHas('product_barcodes', [
            'product_id' => $product->id,
            'barcode' => '036000291452',
            'type' => BarcodeService::TYPE_UPC_A,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_barcodes', [
            'product_id' => $product->id,
            'barcode' => '4006381333931',
            'type' => BarcodeService::TYPE_EAN_13,
            'is_primary' => false,
        ]);
    }

    public function test_product_rejects_duplicate_barcodes_on_same_or_other_product(): void
    {
        $user = User::factory()->create();
        $existing = $this->makeProduct(['barcode' => '036000291452']);
        $existing->syncBarcodes(['036000291452', '4006381333931']);

        $category = Category::first();
        $brand = Brand::first();

        $this->actingAs($user)->from('/inventory/create')->post('/inventory', [
            'name' => 'Dup Barcode Product',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'M1',
            'barcodes' => ['4006381333931'],
            'purchase_price' => 100,
            'selling_price' => 150,
            'quantity' => 1,
        ])->assertRedirect('/inventory/create')->assertSessionHasErrors('barcodes.0');

        $this->actingAs($user)->from('/inventory/create')->post('/inventory', [
            'name' => 'Self Dup Product',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'M2',
            'barcodes' => ['880609000001', '880609000001'],
            'purchase_price' => 100,
            'selling_price' => 150,
            'quantity' => 1,
        ])->assertRedirect('/inventory/create')->assertSessionHasErrors('barcodes.1');
    }

    public function test_product_update_syncs_multiple_barcodes_and_primary_column(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['barcode' => '036000291452']);

        $this->actingAs($user)->put("/inventory/{$product->id}", [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'model' => $product->model,
            'barcodes' => ['4006381333931', '036000291452'],
            'purchase_price' => $product->purchase_price,
            'selling_price' => $product->selling_price,
            'low_stock_threshold' => $product->low_stock_threshold,
        ])->assertRedirect("/inventory/{$product->id}")->assertSessionHasNoErrors();

        $product->refresh();
        $this->assertSame('4006381333931', $product->barcode);
        $this->assertDatabaseHas('product_barcodes', [
            'product_id' => $product->id,
            'barcode' => '4006381333931',
            'type' => BarcodeService::TYPE_EAN_13,
            'is_primary' => true,
        ]);
        $this->assertDatabaseHas('product_barcodes', [
            'product_id' => $product->id,
            'barcode' => '036000291452',
            'type' => BarcodeService::TYPE_UPC_A,
            'is_primary' => false,
        ]);
    }

    public function test_scanner_and_search_resolve_both_primary_secondary_and_leading_zero_barcodes(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['name' => 'Dual Code SSD', 'barcode' => '036000291452']);
        $product->syncBarcodes(['036000291452', '4006381333931']);

        // Lookup by primary UPC-A
        $this->actingAs($user)->getJson('/barcode-scanner/lookup?code=036000291452')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('detected_type', 'upc_a')
            ->assertJsonPath('detected_type_label', 'UPC-A')
            ->assertJsonPath('product.id', $product->id)
            ->assertJsonCount(2, 'product.barcodes');

        // Lookup by secondary EAN-13
        $this->actingAs($user)->getJson('/barcode-scanner/lookup?code=4006381333931')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('detected_type', 'ean_13')
            ->assertJsonPath('detected_type_label', 'EAN-13')
            ->assertJsonPath('matched_barcode.barcode', '4006381333931')
            ->assertJsonPath('product.id', $product->id);

        // Lookup by 0-padded EAN-13 form of the stored 12-digit UPC-A
        $this->actingAs($user)->getJson('/barcode-scanner/lookup?code=0036000291452')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('detected_type', 'ean_13')
            ->assertJsonPath('product.id', $product->id);

        // Stock quick-find resolves secondary EAN-13
        $this->actingAs($user)->get('/stock/find?code=4006381333931')
            ->assertRedirect(route('stock.create', ['product' => $product->id, 'type' => 'in']));

        // Inventory search resolves secondary EAN-13
        $this->actingAs($user)->get('/inventory?q=4006381333931')
            ->assertOk()
            ->assertSee('Dual Code SSD');

        // Soft-deleted product is ignored even via secondary barcode
        $product->delete();
        $this->actingAs($user)->getJson('/barcode-scanner/lookup?code=4006381333931')
            ->assertNotFound()
            ->assertJsonPath('found', false);
    }

    public function test_barcodes_can_be_added_promoted_and_removed_from_product_details_page(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['barcode' => '036000291452']);

        $this->actingAs($user)->post("/inventory/{$product->id}/barcodes", [
            'barcode' => '4006381333931',
        ])->assertRedirect("/inventory/{$product->id}")->assertSessionHas('success');

        $ean = $product->barcodes()->where('barcode', '4006381333931')->firstOrFail();
        $this->assertSame(BarcodeService::TYPE_EAN_13, $ean->type);
        $this->assertFalse($ean->is_primary);

        $this->actingAs($user)->patch("/inventory/{$product->id}/barcodes/{$ean->id}/primary")
            ->assertRedirect("/inventory/{$product->id}")
            ->assertSessionHas('success');

        $this->assertSame('4006381333931', $product->fresh()->barcode);
        $this->assertTrue($ean->fresh()->is_primary);

        $upc = $product->barcodes()->where('barcode', '036000291452')->firstOrFail();
        $this->actingAs($user)->delete("/inventory/{$product->id}/barcodes/{$upc->id}")
            ->assertRedirect("/inventory/{$product->id}")
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('product_barcodes', ['id' => $upc->id]);

        // Cannot delete the last remaining barcode
        $this->actingAs($user)->delete("/inventory/{$product->id}/barcodes/{$ean->id}")
            ->assertRedirect("/inventory/{$product->id}")
            ->assertSessionHas('error');

        $this->assertDatabaseHas('product_barcodes', ['id' => $ean->id]);
    }

    public function test_updated_views_and_csv_export_render_multiple_barcodes_and_types(): void
    {
        $user = User::factory()->create();
        $product = $this->makeProduct(['name' => 'Multi View Item', 'barcode' => '036000291452']);
        $product->syncBarcodes(['036000291452', '4006381333931']);

        $this->actingAs($user)->get('/inventory')
            ->assertOk()
            ->assertSee('036000291452')
            ->assertSee('UPC-A')
            ->assertSee('+1');

        $this->actingAs($user)->get('/inventory/create')
            ->assertOk()
            ->assertSee('Add Another Barcode');

        $this->actingAs($user)->get("/inventory/{$product->id}/edit")
            ->assertOk()
            ->assertSee('036000291452')
            ->assertSee('4006381333931');

        $this->actingAs($user)->get("/inventory/{$product->id}")
            ->assertOk()
            ->assertSee('UPC-A')
            ->assertSee('EAN-13')
            ->assertSee('Add Barcode');

        $this->actingAs($user)->get('/barcode-scanner?code=4006381333931')
            ->assertOk()
            ->assertSee('Multi View Item')
            ->assertSee('EAN-13')
            ->assertSee('UPC-A');

        $this->actingAs($user)->get('/stock/create')
            ->assertOk()
            ->assertSee('036000291452');

        $this->actingAs($user)->get('/pos')
            ->assertOk()
            ->assertSee('4006381333931');

        $csvResponse = $this->actingAs($user)->get('/reports/inventory?export=csv')->assertOk();
        $csv = $csvResponse->streamedContent();
        $this->assertStringContainsString('036000291452 | 4006381333931', $csv);
    }
}
