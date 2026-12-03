<?php

namespace Tests\Feature;

use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_stock_in_adds_units_and_logs_the_movement(): void
    {
        $product = $this->makeProduct(['quantity' => 10]);

        $m = app(StockService::class)->stockIn($product, 5, 'Purchase / restock');

        $this->assertSame(15, $product->fresh()->quantity);
        $this->assertSame(15, $product->quantity, 'the passed-in model is kept current');
        $this->assertSame('in', $m->type);
        $this->assertSame(5, $m->quantity);
        $this->assertSame(10, $m->balance_before);
        $this->assertSame(15, $m->balance_after);
        $this->assertSame(5, $m->delta);
        $this->assertStringStartsWith('SI-', $m->reference);
    }

    public function test_stock_out_removes_units(): void
    {
        $product = $this->makeProduct(['quantity' => 10]);

        $m = app(StockService::class)->stockOut($product, 4, 'Defective');

        $this->assertSame(6, $product->fresh()->quantity);
        $this->assertSame(-4, $m->delta);
        $this->assertSame('−4', $m->delta_label);
        $this->assertStringStartsWith('SO-', $m->reference);
    }

    public function test_stock_out_cannot_go_below_zero_and_changes_nothing(): void
    {
        $product = $this->makeProduct(['quantity' => 3]);

        try {
            app(StockService::class)->stockOut($product, 4, 'Defective');
            $this->fail('Expected a ValidationException');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('quantity', $e->errors());
        }

        $this->assertSame(3, $product->fresh()->quantity);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_removing_exactly_what_is_on_hand_is_allowed(): void
    {
        $product = $this->makeProduct(['quantity' => 3]);

        app(StockService::class)->stockOut($product, 3, 'Defective');

        $this->assertSame(0, $product->fresh()->quantity);
        $this->assertSame('Out of Stock', $product->fresh()->stock_status);
    }

    public function test_stock_count_sets_the_quantity_and_records_the_difference(): void
    {
        $product = $this->makeProduct(['quantity' => 10]);
        $service = app(StockService::class);

        $down = $service->adjust($product, 7, 'Monthly stock count');
        $this->assertSame(7, $product->fresh()->quantity);
        $this->assertSame(3, $down->quantity);
        $this->assertSame(-3, $down->delta);

        $up = $service->adjust($product, 9, 'Count correction');
        $this->assertSame(9, $product->fresh()->quantity);
        $this->assertSame(2, $up->delta);
        $this->assertStringStartsWith('SA-', $up->reference);
    }

    public function test_a_count_that_matches_the_system_is_still_recorded(): void
    {
        $product = $this->makeProduct(['quantity' => 10]);

        $m = app(StockService::class)->adjust($product, 10, 'Monthly stock count');

        $this->assertSame(0, $m->delta);
        $this->assertSame('0', $m->delta_label);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_references_are_unique(): void
    {
        $product = $this->makeProduct(['quantity' => 0]);
        $service = app(StockService::class);

        foreach (range(1, 30) as $_) {
            $service->stockIn($product, 1);
        }

        $this->assertSame(30, StockMovement::distinct()->count('reference'));
        $this->assertSame(30, $product->fresh()->quantity);
    }

    public function test_negative_quantities_are_rejected(): void
    {
        $product = $this->makeProduct();

        $this->expectException(\InvalidArgumentException::class);
        app(StockService::class)->stockIn($product, -1);
    }

    public function test_history_still_shows_a_deleted_product(): void
    {
        $product = $this->makeProduct();
        $m = app(StockService::class)->stockIn($product, 1);
        $product->delete();

        $this->assertSame($product->name, $m->fresh()->product->name);
    }
}
