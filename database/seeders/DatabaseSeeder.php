<?php
namespace Database\Seeders;

use App\Http\Controllers\UserController;
use App\Models\{Product, User};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{DB, Hash};
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        UserController::ensureRolesExist();

        $user = User::firstOrCreate(
            ['username' => 'dave'],
            [
                'name'     => 'Dave',
                'email'    => 'dave@gmail.com',
                'password' => Hash::make('password'),
            ]
        );
        if (! $user->hasRole('Admin')) {
            $user->assignRole('Admin');
        }

        if (Product::withTrashed()->count() === 0 || DB::table('sale_items')->count() === 0) {
            $this->call(InventorySeeder::class);
        }
    }
}
