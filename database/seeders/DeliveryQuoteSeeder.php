<?php

namespace Database\Seeders;

use App\Models\DeliveryQuote;
use Illuminate\Database\Seeder;

class DeliveryQuoteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DeliveryQuote::factory()->create();
    }
}
