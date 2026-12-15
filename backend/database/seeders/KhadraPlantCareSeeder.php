<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class KhadraPlantCareSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')
            || DB::connection()->getDatabaseName() !== 'khadra') {
            throw new RuntimeException('Local khadra database only.');
        }

        DB::transaction(function () {

            $profiles = DB::table('plant_growing_profiles')
                ->where('publication_status', 'draft')
                ->get();

            foreach ($profiles as $profile) {

                $stages = [
                    'establishment',
                    'vegetative',
                ];

                foreach ($stages as $stage) {

                    $key = [
                        'plant_species_id' => $profile->plant_species_id,
                        'plant_growing_profile_id' => $profile->id,
                        'growth_stage' => $stage,
                    ];

                    if (!DB::table('plant_irrigation_profiles')
                        ->where($key)->exists()) {

                        DB::table('plant_irrigation_profiles')->insert(
                            array_merge($key, [
                                'public_id' => (string) Str::ulid(),
                                'publication_status' => 'draft',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ])
                        );
                    }

                    if (!DB::table('plant_nutrition_profiles')
                        ->where($key)->exists()) {

                        DB::table('plant_nutrition_profiles')->insert(
                            array_merge($key, [
                                'public_id' => (string) Str::ulid(),
                                'publication_status' => 'draft',
                                'created_at' => now(),
                                'updated_at' => now(),
                            ])
                        );
                    }
                }
            }
        });

        foreach ([
            'plant_species',
            'plant_growing_profiles',
            'plant_irrigation_profiles',
            'plant_nutrition_profiles',
            'plant_growing_seasons',
            'scientific_sources',
            'agricultural_citations',
            'product_plant_links',
        ] as $table) {
            $this->command->info(
                $table . ': ' . DB::table($table)->count()
            );
        }
    }
}