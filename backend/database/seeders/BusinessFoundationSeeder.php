<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BusinessFoundationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $this->call([
                KhadraOrganizationSeeder::class,
                DepartmentSeeder::class,
                PositionSeeder::class,
                DocumentSequenceSeeder::class,
            ]);
        });
    }
}