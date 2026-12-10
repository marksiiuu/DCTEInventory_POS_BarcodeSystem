<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class ProductImageTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_product_can_be_created_updated_and_cleared_with_picture(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = Category::firstOrCreate(['name' => 'Graphics Card']);
        $brand = Brand::firstOrCreate(['name' => 'ASUS']);

        $file = UploadedFile::fake()->image('rtx4060.png', 300, 300);

        $this->actingAs($user)->post('/inventory', [
            'name' => 'ASUS RTX 4060',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'DUAL-RTX4060',
            'barcodes' => ['4710001000035'],
            'purchase_price' => 19500,
            'selling_price' => 22500,
            'quantity' => 4,
            'image' => $file,
        ])->assertRedirect('/inventory')->assertSessionHasNoErrors();

        $product = Product::where('name', 'ASUS RTX 4060')->firstOrFail();
        $firstPath = $product->image_path;

        $this->assertNotNull($firstPath);
        Storage::disk('public')->assertExists($firstPath);
        $this->assertStringContainsString('/storage/' . $firstPath, $product->image_url);

        // Replace image
        $replacement = UploadedFile::fake()->image('rtx4060-v2.jpg', 300, 300);
        $this->actingAs($user)->put("/inventory/{$product->id}", [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'model' => $product->model,
            'barcodes' => ['4710001000035'],
            'purchase_price' => $product->purchase_price,
            'selling_price' => $product->selling_price,
            'low_stock_threshold' => $product->low_stock_threshold,
            'image' => $replacement,
        ])->assertRedirect("/inventory/{$product->id}")->assertSessionHasNoErrors();

        $secondPath = $product->fresh()->image_path;
        $this->assertNotNull($secondPath);
        $this->assertNotSame($firstPath, $secondPath);
        Storage::disk('public')->assertMissing($firstPath);
        Storage::disk('public')->assertExists($secondPath);

        // Remove image
        $this->actingAs($user)->put("/inventory/{$product->id}", [
            'name' => $product->name,
            'category_id' => $product->category_id,
            'brand_id' => $product->brand_id,
            'model' => $product->model,
            'barcodes' => ['4710001000035'],
            'purchase_price' => $product->purchase_price,
            'selling_price' => $product->selling_price,
            'low_stock_threshold' => $product->low_stock_threshold,
            'remove_image' => '1',
        ])->assertRedirect("/inventory/{$product->id}")->assertSessionHasNoErrors();

        $this->assertNull($product->fresh()->image_path);
        Storage::disk('public')->assertMissing($secondPath);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $category = Category::firstOrCreate(['name' => 'Processor']);
        $brand = Brand::firstOrCreate(['name' => 'AMD']);

        $badFile = UploadedFile::fake()->create('manual.pdf', 100, 'application/pdf');

        $this->actingAs($user)->from('/inventory/create')->post('/inventory', [
            'name' => 'Bad Image Item',
            'category_id' => $category->id,
            'brand_id' => $brand->id,
            'model' => 'X1',
            'barcodes' => ['036000291452'],
            'purchase_price' => 100,
            'selling_price' => 150,
            'quantity' => 2,
            'image' => $badFile,
        ])->assertRedirect('/inventory/create')->assertSessionHasErrors('image');
    }

    public function test_pos_inventory_details_and_lookup_render_product_pictures_and_cart_indicators(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();
        $path = UploadedFile::fake()->image('ryzen.png', 200, 200)->store('products', 'public');
        $withPic = $this->makeProduct(['name' => 'Ryzen With Pic', 'image_path' => $path]);
        $withoutPic = $this->makeProduct(['name' => 'Chip No Pic']);

        $this->actingAs($user)->get('/pos')
            ->assertOk()
            ->assertSee($withPic->image_url, false)
            ->assertSee('pos-in-cart-badge', false)
            ->assertSee($withoutPic->placeholder_icon, false);

        $this->actingAs($user)->get('/inventory')
            ->assertOk()
            ->assertSee($withPic->image_url, false);

        $this->actingAs($user)->get("/inventory/{$withPic->id}")
            ->assertOk()
            ->assertSee($withPic->image_url, false);

        $this->actingAs($user)->get('/barcode-scanner?code=' . $withPic->barcode)
            ->assertOk()
            ->assertSee($withPic->image_url, false);

        $this->actingAs($user)->getJson('/barcode-scanner/lookup?code=' . $withPic->barcode)
            ->assertOk()
            ->assertJsonPath('product.image_url', $withPic->image_url)
            ->assertJsonPath('product.placeholder_icon', 'bi-cpu');
    }
}
