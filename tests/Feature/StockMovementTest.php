<?php

namespace Tests\Feature;

use App\Models\ProductSerial;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/stock')->assertRedirect('/login');
        $this->post('/stock', [])->assertRedirect('/login');
        $this->get('/stock/find?code=1')->assertRedirect('/login');
    }

    public function test_stock_in_is_saved_with_the_employee_and_reason(): void
    {
        $product = $this->makeProduct(['quantity' => 10]);

        $this->actingAs($this->user)->post('/stock', [
            'type' => 'in', 'product_id' => $product->id, 'quantity' => 5, 'reason' => 'Trade-in',
        ])->assertRedirect('/stock')->assertSessionHas('success');

        $this->assertSame(15, $product->fresh()->quantity);
        $m = StockMovement::first();
        $this->assertSame($this->user->id, $m->user_id);
        $this->assertSame('Trade-in', $m->reason);
    }

    public function test_note_is_appended_to_the_reason(): void
    {
        $product = $this->makeProduct();

        $this->actingAs($this->user)->post('/stock', [
            'type' => 'out', 'product_id' => $product->id, 'quantity' => 1,
            'reason' => 'Defective', 'note' => 'no display output',
        ])->assertSessionHasNoErrors();

        $this->assertSame('Defective — no display output', StockMovement::first()->reason);
    }

    public function test_other_reason_needs_a_note(): void
    {
        $product = $this->makeProduct();

        $this->actingAs($this->user)->post('/stock', [
            'type' => 'in', 'product_id' => $product->id, 'quantity' => 1, 'reason' => 'Other',
        ])->assertSessionHasErrors('note');

        $this->assertSame(0, StockMovement::count());
    }

    public function test_removing_more_than_on_hand_is_refused(): void
    {
        $product = $this->makeProduct(['quantity' => 2]);

        $this->actingAs($this->user)->from('/stock/create')->post('/stock', [
            'type' => 'out', 'product_id' => $product->id, 'quantity' => 3, 'reason' => 'Defective',
        ])->assertRedirect('/stock/create')->assertSessionHasErrors('quantity');

        $this->assertSame(2, $product->fresh()->quantity);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_reason_must_belong_to_the_movement_type(): void
    {
        $product = $this->makeProduct();

        // "Defective" is a stock-out reason, not a stock-in reason.
        $this->actingAs($this->user)->post('/stock', [
            'type' => 'in', 'product_id' => $product->id, 'quantity' => 1, 'reason' => 'Defective',
        ])->assertSessionHasErrors('reason');
    }

    public function test_quantity_must_be_at_least_one_except_for_counts(): void
    {
        $product = $this->makeProduct();

        $this->actingAs($this->user)->post('/stock', [
            'type' => 'in', 'product_id' => $product->id, 'quantity' => 0, 'reason' => 'Trade-in',
        ])->assertSessionHasErrors('quantity');

        $this->actingAs($this->user)->post('/stock', [
            'type' => 'adjustment', 'product_id' => $product->id, 'quantity' => 0, 'reason' => 'Monthly stock count',
        ])->assertSessionHasNoErrors();

        $this->assertSame(0, $product->fresh()->quantity);
    }

    public function test_deleted_products_cannot_receive_stock(): void
    {
        $product = $this->makeProduct();
        $product->delete();

        $this->actingAs($this->user)->post('/stock', [
            'type' => 'in', 'product_id' => $product->id, 'quantity' => 1, 'reason' => 'Trade-in',
        ])->assertSessionHasErrors('product_id');
    }

    public function test_scanner_lookup_finds_a_product_by_barcode_code_or_serial(): void
    {
        $product = $this->makeProduct();
        ProductSerial::create(['product_id' => $product->id, 'serial_number' => 'SN-12345']);
        $expected = route('stock.create', ['product' => $product->id, 'type' => 'in']);

        foreach ([$product->barcode, $product->product_code, 'SN-12345', "  {$product->barcode}  "] as $code) {
            $this->actingAs($this->user)->get('/stock/find?code=' . urlencode($code))->assertRedirect($expected);
        }
    }

    public function test_scanner_lookup_reports_unknown_and_empty_codes(): void
    {
        $this->actingAs($this->user)->from('/stock')->get('/stock/find?code=0000')
            ->assertRedirect('/stock')->assertSessionHas('error');

        $this->actingAs($this->user)->from('/stock')->get('/stock/find?code=')
            ->assertRedirect('/stock')->assertSessionHas('error');
    }

    public function test_scanner_lookup_ignores_deleted_products(): void
    {
        $product = $this->makeProduct();
        $product->delete();

        $this->actingAs($this->user)->from('/stock')->get('/stock/find?code=' . $product->barcode)
            ->assertRedirect('/stock')->assertSessionHas('error');
    }

    public function test_history_page_lists_and_filters_movements(): void
    {
        $a = $this->makeProduct(['name' => 'Alpha Board', 'quantity' => 10]);
        $b = $this->makeProduct(['name' => 'Bravo Card', 'quantity' => 10]);
        $service = app(\App\Services\StockService::class);
        $service->stockIn($a, 2, 'Trade-in');
        $service->stockOut($b, 1, 'Defective');

        $this->actingAs($this->user)->get('/stock')
            ->assertOk()->assertSee('Alpha Board')->assertSee('Bravo Card');

        $this->actingAs($this->user)->get('/stock?type=out')
            ->assertOk()->assertSee('Bravo Card')->assertDontSee('Alpha Board');

        $this->actingAs($this->user)->get('/stock?q=Alpha')
            ->assertOk()->assertSee('Alpha Board')->assertDontSee('Bravo Card');

        $this->actingAs($this->user)->get('/stock?from=' . now()->addDay()->toDateString())
            ->assertOk()->assertSee('No stock movements match');
    }

    public function test_history_page_still_loads_when_a_product_was_deleted(): void
    {
        $product = $this->makeProduct(['name' => 'Gone Item']);
        app(\App\Services\StockService::class)->stockIn($product, 1);
        $product->delete();

        $this->actingAs($this->user)->get('/stock')->assertOk()->assertSee('Gone Item')->assertSee('(deleted)');
    }

    public function test_record_stock_form_opens_with_the_product_preselected(): void
    {
        $product = $this->makeProduct(['name' => 'Preselected Item']);

        $this->actingAs($this->user)->get("/stock/create?product={$product->id}&type=out")
            ->assertOk()->assertSee('Preselected Item');
    }

    public function test_creating_a_product_logs_its_initial_stock(): void
    {
        $this->makeProduct(); // creates the Processor category and AMD brand
        $category = \App\Models\Category::first();
        $brand = \App\Models\Brand::first();

        $this->actingAs($this->user)->post('/inventory', [
            'name' => 'New CPU', 'category_id' => $category->id, 'brand_id' => $brand->id,
            'model' => 'X1', 'barcode' => '9990001', 'serial_number' => 'SN-NEW-1',
            'purchase_price' => 100, 'selling_price' => 150, 'quantity' => 6,
        ])->assertRedirect('/inventory');

        $product = \App\Models\Product::where('barcode', '9990001')->firstOrFail();
        $this->assertSame(6, $product->quantity);
        $this->assertSame('SN-NEW-1', $product->serials()->first()->serial_number);

        $m = $product->movements()->first();
        $this->assertSame('in', $m->type);
        $this->assertSame('Initial stock', $m->reason);
        $this->assertSame(0, $m->balance_before);
        $this->assertSame(6, $m->balance_after);
    }

    public function test_product_page_shows_history_and_stock_buttons(): void
    {
        $product = $this->makeProduct(['quantity' => 10]);
        app(\App\Services\StockService::class)->stockOut($product, 2, 'Defective');

        $this->actingAs($this->user)->get("/inventory/{$product->id}")
            ->assertOk()->assertSee('Stock count')->assertSee('−2')->assertSee('10 → 8');
    }
}
