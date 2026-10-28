<?php
namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
/**
 * Tank list taken from the WinCC screens used for the demo page.
 * Confirm IDs, heights and capacities with the SCADA programmer, then edit the scada_tanks table.
 * Safe to run more than once.
 */
class ScadaTankSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now('UTC')->format('Y-m-d H:i:s');
        // scada_id, tank_no, area, product, capacity_l, max_height_m
        $tanks = [
            ['GDT-1', 20, 1, 'Gasoline', 2000000, 17.536],
            ['GDT-2', 21, 1, 'Gasoline', 2000000, 17.536],
            ['GMT-1', 19, 1, 'Gasoline', 10000000, 18.000],
            ['DDT-1', 18, 1, 'Diesel', 1500000, 16.000],
            ['DMT-1', 17, 1, 'Diesel', 20000000, 20.000],
            ['CT-1', 25, 2, 'CME', 120000, 9.000],
            ['CT-2', 24, 2, 'CME', 120000, 9.000],
            ['EDT-1', 23, 2, 'Ethanol', 120000, 9.000],
            ['EMT-1', 22, 2, 'Ethanol', 1000000, 14.000],
        ];

        foreach ($tanks as $i => [$id, $no, $area, $product, $cap, $maxH]) {
            DB::table('scada_tanks')->updateOrInsert(
                ['scada_id' => $id],
                [
                    'tank_no' => $no,
                    'area' => $area,
                    'sort_order' => $i + 1,
                    'product' => $product,
                    'capacity_l' => $cap,
                    'max_height_m' => $maxH,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }
    }
}