<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Seeders that fill the database with made-up designers, shoppers, orders and payments. They refuse to run
 * on the live site, where that data would mix with real customers' orders and money.
 */
abstract class DemoSeeder extends Seeder
{
    /**
     * @param  array<string, mixed>  $parameters
     */
    public function __invoke(array $parameters = []): mixed
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo data cannot be loaded on the live site. Use "php artisan asonex:create-admin" to create the first administrator.');
        }

        return parent::__invoke($parameters);
    }
}
