<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitSeeder extends Seeder
{
    public function run(): void
    {
        $units = [
            ['piece', 'قطعة', 'Piece', 'pc', 'count', true],
            ['dozen', 'دزينة', 'Dozen', 'dz', 'count', false],

            ['kg', 'كيلوغرام', 'Kilogram', 'kg', 'mass', true],
            ['g', 'غرام', 'Gram', 'g', 'mass', false],
            ['mg', 'مليغرام', 'Milligram', 'mg', 'mass', false],
            ['ton', 'طن متري', 'Metric Ton', 't', 'mass', false],

            ['l', 'لتر', 'Liter', 'L', 'volume', true],
            ['ml', 'مليلتر', 'Milliliter', 'mL', 'volume', false],
            ['m3', 'متر مكعب', 'Cubic Meter', 'm3', 'volume', false],

            ['m', 'متر', 'Meter', 'm', 'length', true],
            ['cm', 'سنتيمتر', 'Centimeter', 'cm', 'length', false],
            ['mm', 'مليمتر', 'Millimeter', 'mm', 'length', false],
            ['km', 'كيلومتر', 'Kilometer', 'km', 'length', false],

            ['m2', 'متر مربع', 'Square Meter', 'm2', 'area', true],
            ['dunum', 'دونم', 'Dunum', 'dunum', 'area', false],
            ['hectare', 'هكتار', 'Hectare', 'ha', 'area', false],

            ['hour', 'ساعة', 'Hour', 'h', 'time', true],
            ['minute', 'دقيقة', 'Minute', 'min', 'time', false],
            ['day', 'يوم', 'Day', 'd', 'time', false],

            ['bag', 'كيس', 'Bag', 'bag', 'packaging', false],
            ['box', 'صندوق', 'Box', 'box', 'packaging', false],
            ['pot', 'أصيص', 'Pot', 'pot', 'packaging', false],
            ['tray', 'صينية', 'Tray', 'tray', 'packaging', false],
            ['pack', 'عبوة', 'Pack', 'pack', 'packaging', false],
        ];

        foreach ($units as [$code, $ar, $en, $symbol, $dimension, $base]) {
            DB::table('units')->insertOrIgnore([
                'code' => $code,
                'name_ar' => $ar,
                'name_en' => $en,
                'symbol' => $symbol,
                'dimension' => $dimension,
                'is_base_unit' => $base,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}