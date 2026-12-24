<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Tariff;

class TariffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $tariffs = [
            [
                'vehicle_type' => 'motor',
                'initial_rate' => 0,
                'hourly_rate' => 2000,
                'lost_ticket_fee' => 20000,
                'status' => true,
            ],
            [
                'vehicle_type' => 'mobil',
                'initial_rate' => 0,
                'hourly_rate' => 4000,
                'lost_ticket_fee' => 50000,
                'status' => true,
            ],
            [
                'vehicle_type' => 'bus',
                'initial_rate' => 0,
                'hourly_rate' => 10000,
                'lost_ticket_fee' => 100000,
                'status' => true,
            ],
            [
                'vehicle_type' => 'truk',
                'initial_rate' => 0,
                'hourly_rate' => 8000,
                'lost_ticket_fee' => 80000,
                'status' => true,
            ],
        ];

        foreach ($tariffs as $tariff) {
            Tariff::create($tariff);
        }
    }
}
