<?php

namespace Tests\Feature;

use App\Models\Brand;
use App\Models\Category;
use App\Models\User;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_guests_are_sent_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_root_goes_to_the_dashboard(): void
    {
        $this->get('/')->assertRedirect('/dashboard');
    }

    public function test_empty_store_shows_helpful_empty_states(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')
            ->assertOk()
            ->assertSee('Every product is above its low-stock limit.')
            ->assertSee('No stock movements yet')
            ->assertSee('No categories yet');
    }

    public function test_headline_numbers_are_correct(): void
    {
        $this->makeProduct(['quantity' => 10, 'low_stock_threshold' => 5, 'purchase_price' => 100, 'selling_price' => 150]); // in stock
        $this->makeProduct(['quantity' => 3,  'low_stock_threshold' => 5, 'purchase_price' => 200, 'selling_price' => 300]); // low
        $this->makeProduct(['quantity' => 0,  'low_stock_threshold' => 5, 'purchase_price' => 50,  'selling_price' => 80]);  // out
        $gone = $this->makeProduct(['quantity' => 99, 'purchase_price' => 1000, 'selling_price' => 2000]);
        $gone->delete();

        $r = $this->actingAs(User::factory()->create())->get('/dashboard');

        $r->assertOk();
        $totals = $r->viewData('totals');
        $this->assertSame(3, $totals['products']);          // the deleted product is left out
        $this->assertSame(13, $totals['units']);
        $this->assertSame(1, $totals['low']);
        $this->assertSame(1, $totals['out']);
        $this->assertSame(1, $totals['in']);
        $this->assertEquals(10 * 100 + 3 * 200, $totals['cost_value']);
        $this->assertEquals(10 * 150 + 3 * 300, $totals['retail_value']);
        $r->assertSee('₱1,600.00')->assertSee('₱2,400.00');
    }

    public function test_restock_list_only_has_products_at_or_below_their_limit_lowest_first(): void
    {
        $this->makeProduct(['name' => 'Plenty Item', 'quantity' => 50]);
        $this->makeProduct(['name' => 'Low Item', 'quantity' => 4]);
        $this->makeProduct(['name' => 'Empty Item', 'quantity' => 0]);
        $this->makeProduct(['name' => 'Edge Item', 'quantity' => 5]); // exactly at the limit counts as low

        $r = $this->actingAs(User::factory()->create())->get('/dashboard');

        $r->assertSeeInOrder(['Empty Item', 'Low Item', 'Edge Item'])->assertDontSee('Plenty Item');
    }

    public function test_units_by_category(): void
    {
        $cpu = Category::create(['name' => 'Processor']);
        $ram = Category::create(['name' => 'Memory']);
        $brand = Brand::create(['name' => 'Any']);
        $this->makeProduct(['category_id' => $cpu->id, 'brand_id' => $brand->id, 'quantity' => 4]);
        $this->makeProduct(['category_id' => $cpu->id, 'brand_id' => $brand->id, 'quantity' => 6]);
        $this->makeProduct(['category_id' => $ram->id, 'brand_id' => $brand->id, 'quantity' => 2]);

        $cats = $this->actingAs(User::factory()->create())->get('/dashboard')->viewData('categories');

        $this->assertSame(['Processor' => 10, 'Memory' => 2], $cats->pluck('units', 'name')->map(fn ($u) => (int) $u)->all());
    }

    public function test_seven_day_chart_counts_units_in_and_out_per_day(): void
    {
        $p = $this->makeProduct(['quantity' => 20]);
        $s = app(StockService::class);

        $s->stockIn($p, 5, 'Trade-in');                                   // today
        $s->stockOut($p, 2, 'Defective');                                 // today
        $s->stockOut($p, 4, 'Defective', null, now()->subDays(3));        // 3 days ago
        $s->adjust($p, 10, 'Monthly stock count');                        // today: 19 -> 10, so -9
        $s->stockIn($p, 100, 'Trade-in', null, now()->subDays(10));       // outside the window

        $flow = $this->actingAs(User::factory()->create())->get('/dashboard')->viewData('flow');

        $this->assertCount(7, $flow);
        $today = end($flow);
        $this->assertSame(['in' => 5, 'out' => 11], ['in' => $today['in'], 'out' => $today['out']]);
        $this->assertSame(4, $flow[3]['out']);
        $this->assertSame(0, array_sum(array_column(array_slice($flow, 0, 3), 'in')));
    }

    public function test_recent_movements_show_who_did_what(): void
    {
        $user = User::factory()->create(['name' => 'Aling Rosa']);
        $p = $this->makeProduct(['name' => 'Moved Item']);
        app(StockService::class)->stockIn($p, 3, 'Trade-in', $user->id);

        $this->actingAs($user)->get('/dashboard')
            ->assertSee('Moved Item')->assertSee('Stock in')->assertSee('+3')->assertSee('Aling Rosa');
    }
}
