<?php

namespace Database\Seeders;

use Database\Seeders\Catalog\CatalogSeeder;
use Database\Seeders\Channels\ChannelSyncSeeder;
use Database\Seeders\Orders\OrderFlowSeeder;
use Database\Seeders\Users\UserSeeder;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        app(UserSeeder::class)->run();

        $catalog = app(CatalogSeeder::class)->seed();

        app(OrderFlowSeeder::class)->seed($catalog['products'], $catalog['batches']);
        app(ChannelSyncSeeder::class)->seed($catalog['products']);
    }
}
