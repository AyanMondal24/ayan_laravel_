<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */

    public function run(): void
    {
        $this->call([
        AddressSeeder::class,
        AdminsSeeder::class,
        CategoriesSeeder::class,
        CouponsSeeder::class,
        Order_detailsSeeder::class,
        OrdersSeeder::class,
        Product_imagesSeeder::class,
        Product_unitsSeeder::class,
        ProductsSeeder::class,
        UsersSeeder::class
    ]);
        // User::factory(10)->create();

        User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);
    }
}
