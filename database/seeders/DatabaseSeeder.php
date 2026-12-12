<?php
namespace Database\Seeders;

use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach (array_keys(UserController::ROLES) as $roleName) {
            Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
        }

        $user = User::create([
            'name'     => 'Dave',
            'username' => 'dave',
            'email'    => 'dave@gmail.com',
            'password' => Hash::make('password'),
        ]);
        $user->assignRole('Admin');

        $this->call(InventorySeeder::class);
    }
}
