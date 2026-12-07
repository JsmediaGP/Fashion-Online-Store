<?php

namespace Database\Seeders;

use App\Models\DeliveryQuote;

class DeliveryQuoteSeeder extends DemoSeeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DeliveryQuote::factory()->create();
    }
}
