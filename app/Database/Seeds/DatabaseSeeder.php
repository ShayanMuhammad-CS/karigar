<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CategoriesAndServicesSeeder::class);
        $this->call(UsersAndProvidersSeeder::class);
        $this->call(MarketplaceSampleSeeder::class);
        $this->call(TagsSeeder::class);
    }
}
