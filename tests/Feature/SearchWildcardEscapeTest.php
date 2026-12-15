<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\PcBundle;
use App\Models\Sale;
use App\Models\StockMovement;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesInventory;
use Tests\TestCase;

class SearchWildcardEscapeTest extends TestCase
{
    use RefreshDatabase, MakesInventory;

    public function test_percent_and_underscore_are_matched_literally_across_all_search_endpoints(): void
    {
        $admin = $this->makeUserWithRole('Admin', [
            'name' => 'Literal % User',
            'username' => 'literal_user',
            'email' => 'literal@example.com',
        ]);
        $otherUser = $this->makeUserWithRole('Cashier', [
            'name' => 'Regular Cashier',
            'username' => 'regularcashier',
            'email' => 'cashier@example.com',
        ]);

        $percentProduct = $this->makeProduct([
            'name' => 'UPS 95% Efficiency',
            'model' => 'UPS-95%',
            'quantity' => 5,
        ]);
        $plainProduct = $this->makeProduct([
            'name' => 'Standard ATX Case',
            'model' => 'ATX-100',
            'quantity' => 5,
        ]);

        $percentBundle = PcBundle::create([
            'bundle_code' => 'BND-10%',
            'name' => 'Promo 10% Build',
            'condition' => 'brand_new',
            'selling_price' => 25000,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $percentBundle->items()->create(['product_id' => $percentProduct->id, 'quantity' => 1]);

        $plainBundle = PcBundle::create([
            'bundle_code' => 'BND-STD',
            'name' => 'Standard Build',
            'condition' => 'brand_new',
            'selling_price' => 20000,
            'is_active' => true,
            'created_by' => $admin->id,
        ]);
        $plainBundle->items()->create(['product_id' => $plainProduct->id, 'quantity' => 1]);

        Sale::create([
            'invoice_number' => 'INV-95%-01',
            'user_id' => $otherUser->id,
            'customer_name' => 'Percent Customer',
            'subtotal' => 1000,
            'discount' => 0,
            'tax' => 0,
            'total' => 1000,
            'payment_method' => 'cash',
            'amount_paid' => 1000,
            'change_amount' => 0,
        ]);
        Sale::create([
            'invoice_number' => 'INV-PLAIN-02',
            'user_id' => $otherUser->id,
            'customer_name' => 'Ordinary Buyer',
            'subtotal' => 1000,
            'discount' => 0,
            'tax' => 0,
            'total' => 1000,
            'payment_method' => 'cash',
            'amount_paid' => 1000,
            'change_amount' => 0,
        ]);

        StockMovement::create([
            'product_id' => $percentProduct->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'quantity' => 5,
            'balance_before' => 0,
            'balance_after' => 5,
            'reason' => 'Initial stock',
            'reference' => 'REF-50%-IN',
        ]);
        StockMovement::create([
            'product_id' => $plainProduct->id,
            'user_id' => $admin->id,
            'type' => 'in',
            'quantity' => 5,
            'balance_before' => 0,
            'balance_after' => 5,
            'reason' => 'Initial stock',
            'reference' => 'REF-STD-IN',
        ]);

        AuditLog::create([
            'user_id' => $otherUser->id,
            'sale_id' => 1,
            'sale_item_id' => null,
            'module' => 'POS',
            'action' => 'price_override',
            'old_price' => 1000,
            'new_price' => 900,
            'reason' => 'Matched 10% promo',
            'description' => 'Override with 10% promo',
        ]);
        AuditLog::create([
            'user_id' => $otherUser->id,
            'module' => 'users',
            'action' => 'login',
            'description' => 'Plain user login',
        ]);

        // Inventory search for "%" only matches literal % product
        $this->actingAs($admin)->get('/inventory?q=' . urlencode('%'))
            ->assertOk()
            ->assertSee('UPS 95% Efficiency')
            ->assertDontSee('Standard ATX Case');

        // POS products API search for "%" returns only literal % product and bundle
        $this->actingAs($admin)->getJson('/pos/products?q=' . urlencode('%'))
            ->assertOk()
            ->assertSee('UPS 95% Efficiency')
            ->assertSee('Promo 10% Build')
            ->assertDontSee('Standard ATX Case')
            ->assertDontSee('Standard Build');

        // Bundles search for "%" matches only literal % bundle
        $this->actingAs($admin)->get('/bundles?q=' . urlencode('%'))
            ->assertOk()
            ->assertSee('Promo 10% Build')
            ->assertDontSee('Standard Build');

        // Sales search for "%" matches only literal % invoice
        $this->actingAs($admin)->get('/sales?q=' . urlencode('%'))
            ->assertOk()
            ->assertSee('INV-95%-01')
            ->assertDontSee('INV-PLAIN-02');

        // Audit logs search for "%" matches only literal % log (checks both description & reason columns)
        $this->actingAs($admin)->get('/audit-logs?q=' . urlencode('%'))
            ->assertOk()
            ->assertSee('Override with 10% promo')
            ->assertDontSee('Plain user login');

        $this->actingAs($admin)->get('/audit-logs?q=' . urlencode('10% promo'))
            ->assertOk()
            ->assertSee('Override with 10% promo')
            ->assertDontSee('Plain user login');

        // Stock movements search for "%" matches only literal % reference/product
        $this->actingAs($admin)->get('/stock?q=' . urlencode('%'))
            ->assertOk()
            ->assertSee('REF-50%-IN')
            ->assertDontSee('REF-STD-IN');

        // Users search for "_" matches only literal underscore username
        $this->actingAs($admin)->get('/users?q=' . urlencode('_'))
            ->assertOk()
            ->assertSee('literal_user')
            ->assertDontSee('regularcashier');
    }
}
