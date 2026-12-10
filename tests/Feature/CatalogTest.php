<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class CatalogTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = $this->makeUserWithRole('Inventory Staff');
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/categories')->assertRedirect('/login');
        $this->get('/brands')->assertRedirect('/login');
    }

    public function test_pages_list_items_with_product_counts(): void
    {
        $this->makeProduct();
        $this->makeProduct();

        $this->actingAs($this->user)->get('/categories')->assertOk()->assertSee('Processor')->assertSee('Add a category');
        $this->actingAs($this->user)->get('/brands')->assertOk()->assertSee('AMD')->assertSee('Add a brand');
    }

    public function test_add_trims_the_name_and_rejects_duplicates(): void
    {
        $this->actingAs($this->user)->post('/categories', ['name' => '  Cooling  '])->assertSessionHas('success');
        $this->assertTrue(Category::where('name', 'Cooling')->exists());

        $this->actingAs($this->user)->post('/categories', ['name' => 'Cooling'])->assertSessionHasErrors('name');
        $this->assertSame(1, Category::count());

        $this->actingAs($this->user)->post('/brands', ['name' => ''])->assertSessionHasErrors('name');
    }

    public function test_rename_and_keep_the_same_name_is_fine_but_a_taken_name_is_not(): void
    {
        $a = Category::create(['name' => 'Cases']);
        Category::create(['name' => 'Fans']);

        $this->actingAs($this->user)->patch("/categories/{$a->id}", ['name' => 'Cases'])->assertSessionHasNoErrors();
        $this->actingAs($this->user)->patch("/categories/{$a->id}", ['name' => 'Fans'])->assertSessionHasErrors('name');
        $this->actingAs($this->user)->patch("/categories/{$a->id}", ['name' => 'PC Cases'])->assertSessionHas('success');

        $this->assertSame('PC Cases', $a->fresh()->name);
    }

    public function test_unused_item_can_be_deleted(): void
    {
        $brand = Brand::create(['name' => 'Unused']);

        $this->actingAs($this->user)->delete("/brands/{$brand->id}")->assertSessionHas('success');

        $this->assertNull(Brand::find($brand->id));
    }

    public function test_item_in_use_cannot_be_deleted_even_by_a_deleted_product(): void
    {
        $product = $this->makeProduct();

        $this->actingAs($this->user)->delete("/categories/{$product->category_id}")->assertSessionHas('error');
        $this->assertNotNull(Category::find($product->category_id));

        $product->delete(); // soft delete: the row still references the category

        $this->actingAs($this->user)->delete("/brands/{$product->brand_id}")->assertSessionHas('error');
        $this->assertNotNull(Brand::find($product->brand_id));
    }

    public function test_categories_and_brands_buttons_are_inside_inventory_not_sidebar(): void
    {
        $response = $this->actingAs($this->user)->get('/inventory');

        $response->assertOk()
            ->assertSee(route('categories.index'), false)
            ->assertSee(route('brands.index'), false)
            ->assertDontSee('<div class="sidebar-sub-group">', false);
    }
}
