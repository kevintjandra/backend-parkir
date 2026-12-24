<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ParkingArea;

class ParkingAreaSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $areas = [
            [
                'area_name' => 'Area Motor A',
                'capacity' => 50,
                'vehicle_type' => 'motor',
                'status' => true,
            ],
            [
                'area_name' => 'Area Motor B',
                'capacity' => 50,
                'vehicle_type' => 'motor',
                'status' => true,
            ],
            [
                'area_name' => 'Area Mobil A',
                'capacity' => 30,
                'vehicle_type' => 'mobil',
                'status' => true,
            ],
            [
                'area_name' => 'Area Mobil B',
                'capacity' => 30,
                'vehicle_type' => 'mobil',
                'status' => true,
            ],
            [
                'area_name' => 'Area Bus',
                'capacity' => 10,
                'vehicle_type' => 'bus',
                'status' => true,
            ],
            [
                'area_name' => 'Area Truk',
                'capacity' => 15,
                'vehicle_type' => 'truk',
                'status' => true,
            ],
        ];

        foreach ($areas as $area) {
            ParkingArea::create($area);
        }
    }
}
