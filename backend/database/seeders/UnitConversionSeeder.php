<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class UnitConversionSeeder extends Seeder
{
    public function run(): void
    {
        $conversions = [

            // Count
            ['dozen', 'piece', '12'],

            // Mass
            ['g', 'kg', '0.001'],
            ['mg', 'kg', '0.000001'],
            ['ton', 'kg', '1000'],

            // Volume
            ['ml', 'l', '0.001'],
            ['m3', 'l', '1000'],

            // Length
            ['cm', 'm', '0.01'],
            ['mm', 'm', '0.001'],
            ['km', 'm', '1000'],

            // Area
            ['dunum', 'm2', '1000'],
            ['hectare', 'm2', '10000'],

            // Time
            ['minute', 'hour', '0.016666666667'],
            ['day', 'hour', '24'],
        ];

        DB::transaction(function () use ($conversions) {

            $units = DB::table('units')
                ->get()
                ->keyBy('code');

            foreach ($conversions as [$from, $to, $factor]) {

                $fromUnit = $units->get($from);
                $toUnit = $units->get($to);

                if (!$fromUnit || !$toUnit) {
                    throw new RuntimeException(
                        "Missing unit: {$from} or {$to}"
                    );
                }

                if ($fromUnit->dimension !== $toUnit->dimension) {
                    throw new RuntimeException(
                        "Incompatible dimensions: {$from} -> {$to}"
                    );
                }

                $exists = DB::table('unit_conversions')
                    ->where('from_unit_id', $fromUnit->id)
                    ->where('to_unit_id', $toUnit->id)
                    ->exists();

                if ($exists) {
                    continue;
                }

                DB::table('unit_conversions')->insert([
                    'from_unit_id' => $fromUnit->id,
                    'to_unit_id' => $toUnit->id,
                    'factor' => $factor,
                    'offset' => '0',
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}