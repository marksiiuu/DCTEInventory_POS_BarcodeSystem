<?php

namespace Tests\Concerns;

use App\Http\Controllers\UserController;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Spatie\Permission\Models\Role;

trait MakesInventory
{
    private int $productCounter = 0;

    protected function makeUserWithRole(string $role = 'Admin', array $attributes = []): User
    {
        UserController::ensureRolesExist();
        $user = User::factory()->create($attributes);
        $user->assignRole($role);

        return $user;
    }

    protected function makeProduct(array $overrides = []): Product
    {
        $n = ++$this->productCounter;

        return Product::create($overrides + [
            'product_code'        => sprintf('DCTE-%04d', $n),
            'name'                => "Test Product {$n}",
            'category_id'         => Category::firstOrCreate(['name' => 'Processor'])->id,
            'brand_id'            => Brand::firstOrCreate(['name' => 'AMD'])->id,
            'model'               => "Model {$n}",
            'barcode'             => sprintf('47100010%05d', $n),
            'selling_price'       => 1500,
            'quantity'            => 10,
            'low_stock_threshold' => 5,
        ]);
    }
}
