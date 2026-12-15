<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class KhadraGrowingDataSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')
            || DB::connection()->getDatabaseName() !== 'khadra') {
            throw new RuntimeException('Local khadra database only.');
        }

        // Preliminary horticultural estimates.
        // Not verified scientific recommendations.
        //
        // Scientific name => [
        // temperature min, max, preferred,
        // pH min, max,
        // sunlight hours min, max,
        // frost tolerance, care group
        // ]

        $plants = [
            'Olea europaea' => [15, 35, 25, 6, 8, 6, 10, null, 'olive'],
            'Citrus limon' => [15, 32, 25, 5.5, 7, 6, 10, false, 'citrus'],
            'Citrus sinensis' => [15, 32, 25, 6, 7.5, 6, 10, null, 'citrus'],
            'Punica granatum' => [18, 35, 28, 5.5, 7.5, 6, 10, null, 'fruit'],
            'Ficus carica' => [15, 35, 25, 6, 7.5, 6, 10, null, 'fruit'],
            'Malus domestica' => [15, 28, 22, 6, 7, 6, 10, null, 'deciduous'],
            'Prunus persica' => [18, 30, 24, 6, 7, 6, 10, null, 'deciduous'],
            'Prunus armeniaca' => [15, 30, 23, 6, 7.5, 6, 10, null, 'deciduous'],
            'Prunus dulcis' => [15, 32, 25, 6, 8, 6, 10, null, 'deciduous'],

            'Epipremnum aureum' => [18, 30, 24, 6, 7, null, null, false, 'indoor'],
            'Dracaena trifasciata' => [18, 30, 24, 6, 7.5, null, null, false, 'dry_indoor'],
            'Zamioculcas zamiifolia' => [18, 30, 24, 6, 7, null, null, false, 'dry_indoor'],
            'Ficus elastica' => [18, 28, 23, 6, 7, null, null, false, 'indoor'],
            'Chlorophytum comosum' => [15, 27, 22, 6, 7, null, null, false, 'indoor'],

            'Dianthus caryophyllus' => [10, 25, 18, 6, 7.5, 6, 8, null, 'flower'],

            'Solanum lycopersicum' => [18, 30, 24, 6, 6.8, 6, 10, false, 'vegetable'],
            'Cucumis sativus' => [18, 32, 26, 6, 7, 6, 10, false, 'vegetable'],
            'Lactuca sativa' => [10, 24, 18, 6, 7, 4, 8, null, 'leafy'],
            'Daucus carota' => [10, 25, 18, 6, 7, 6, 8, null, 'root'],
            'Solanum melongena' => [20, 32, 27, 5.5, 7, 6, 10, false, 'vegetable'],
            'Cucurbita pepo' => [18, 32, 25, 6, 7.5, 6, 10, false, 'vegetable'],
            'Abelmoschus esculentus' => [21, 35, 29, 6, 7.5, 6, 10, false, 'vegetable'],
            'Spinacia oleracea' => [5, 22, 15, 6, 7.5, 4, 8, null, 'leafy'],
            'Raphanus sativus' => [10, 24, 17, 6, 7, 6, 8, null, 'root'],

            'Crocus sativus' => [10, 25, 18, 6, 8, 6, 8, null, 'bulb'],
            'Agave amica' => [18, 30, 25, 6, 7.5, 6, 8, false, 'flower'],

            'Salvia rosmarinus' => [15, 30, 23, 6, 8, 6, 10, null, 'dry_herb'],
            'Petroselinum crispum' => [10, 25, 18, 6, 7, 4, 8, null, 'leafy'],
            'Coriandrum sativum' => [10, 25, 18, 6, 7.5, 4, 8, null, 'leafy'],
            'Anethum graveolens' => [15, 27, 21, 6, 7.5, 6, 8, null, 'leafy'],
            'Melissa officinalis' => [15, 28, 22, 6, 7.5, 4, 8, null, 'leafy'],
            'Origanum majorana' => [15, 30, 23, 6, 8, 6, 8, false, 'dry_herb'],

            'Aloe vera' => [18, 32, 25, 6, 8, null, null, false, 'succulent'],
            'Crassula ovata' => [15, 28, 22, 6, 7.5, null, null, false, 'succulent'],
        ];

        $care = [
            'olive' => [
                'الري العميق حسب رطوبة التربة وعمر الشجرة.',
                'Deep irrigation according to soil moisture and tree age.',
                'حدد التسميد بناء على تحليل التربة والأوراق.',
                'Base fertilization on soil and leaf analysis.',
            ],
            'citrus' => [
                'حافظ على رطوبة متوازنة وتجنب تشبع الجذور بالماء.',
                'Maintain balanced moisture and avoid waterlogging.',
                'حدد العناصر الكبرى والصغرى حسب التحليل وعمر الشجرة.',
                'Determine macro and micronutrients from analysis and tree age.',
            ],
            'fruit' => [
                'اضبط الري حسب مرحلة النمو والطقس ورطوبة التربة.',
                'Adjust irrigation to growth stage, weather and soil moisture.',
                'حدد احتياجات التسميد حسب التحليل والحمل الثمري.',
                'Determine fertilizer needs from analysis and fruit load.',
            ],
            'deciduous' => [
                'اضبط الري حسب النمو الموسمي وتجنب ركود المياه.',
                'Adjust irrigation to seasonal growth and avoid standing water.',
                'راع عمر الشجرة والصنف ومرحلة النمو عند التسميد.',
                'Consider tree age, cultivar and growth stage when fertilizing.',
            ],
            'indoor' => [
                'إضاءة ساطعة غير مباشرة والري بعد جفاف الطبقة السطحية.',
                'Bright indirect light; water after the surface begins to dry.',
                'استخدم سمادا مناسبا للنباتات الداخلية وفق تعليمات المنتج.',
                'Use suitable houseplant fertilizer according to its label.',
            ],
            'dry_indoor' => [
                'اترك الوسط الزراعي يجف بين الريات وتجنب الإفراط بالري.',
                'Allow the growing medium to dry between watering.',
                'تسميد معتدل أثناء النمو الفعلي فقط.',
                'Moderate feeding during active growth only.',
            ],
            'flower' => [
                'حافظ على رطوبة مناسبة دون تشبع الوسط الزراعي.',
                'Maintain suitable moisture without saturating the medium.',
                'اضبط التسميد حسب مرحلة النمو والإزهار.',
                'Adjust feeding according to growth and flowering stage.',
            ],
            'vegetable' => [
                'يفضل الري المنتظم عند الجذور حسب الطقس ورطوبة التربة.',
                'Use regular root-zone irrigation based on weather and moisture.',
                'حدد برنامج التسميد حسب تحليل التربة ومرحلة المحصول.',
                'Base the fertilizer program on soil analysis and crop stage.',
            ],
            'leafy' => [
                'حافظ على رطوبة منتظمة مع تصريف جيد.',
                'Maintain consistent moisture with good drainage.',
                'تجنب الإفراط في التسميد النيتروجيني.',
                'Avoid excessive nitrogen fertilization.',
            ],
            'root' => [
                'حافظ على رطوبة متوازنة لتجنب تشقق الجذور.',
                'Maintain balanced moisture to reduce root splitting.',
                'استخدم برنامج تسميد مبنيا على تحليل التربة.',
                'Use a soil-test-based fertilizer program.',
            ],
            'bulb' => [
                'اضبط الري حسب النمو والسكون وتجنب تعفن الكورمات.',
                'Adjust watering to growth and dormancy; avoid corm rot.',
                'حدد التسميد حسب خصوبة التربة ومرحلة النمو.',
                'Determine feeding from soil fertility and growth stage.',
            ],
            'dry_herb' => [
                'اترك التربة تجف جزئيا بين الريات.',
                'Allow soil to dry partially between watering.',
                'تجنب التسميد المفرط.',
                'Avoid excessive fertilization.',
            ],
            'succulent' => [
                'اترك الوسط يجف بين الريات واستخدم تصريفا ممتازا.',
                'Allow the medium to dry between watering; ensure excellent drainage.',
                'استخدم سمادا مخصصا للعصاريات حسب تعليمات المنتج.',
                'Use succulent fertilizer according to its label.',
            ],
        ];

        DB::transaction(function () use ($plants, $care) {

            $processed = 0;

            foreach ($plants as $scientificName => $values) {

                $species = DB::table('plant_species')
                    ->where('scientific_name', $scientificName)
                    ->first();

                if (!$species) {
                    throw new RuntimeException(
                        "Missing species: {$scientificName}"
                    );
                }

                [
                    $min, $max, $optimal,
                    $phMin, $phMax,
                    $sunMin, $sunMax,
                    $frost, $group
                ] = $values;

                if ($min > $optimal || $optimal > $max
                    || $phMin < 0 || $phMax > 14
                    || $phMin > $phMax
                    || ($sunMin !== null && $sunMax !== null
                        && ($sunMin > $sunMax || $sunMax > 24))) {
                    throw new RuntimeException(
                        "Invalid values: {$scientificName}"
                    );
                }

                $profiles = DB::table('plant_growing_profiles')
                    ->where('plant_species_id', $species->id)
                    ->whereNull('plant_variety_id')
                    ->where('publication_status', 'draft')
                    ->get();

                if ($profiles->count() !== 1) {
                    throw new RuntimeException(
                        "Expected one draft profile: {$scientificName}"
                    );
                }

                [$waterAr, $waterEn, $nutritionAr, $nutritionEn]
                    = $care[$group];

                foreach ($profiles as $profile) {

                    $data = [
                        'temperature_min_c' => $min,
                        'temperature_max_c' => $max,
                        'temperature_optimal_c' => $optimal,
                        'soil_ph_min' => $phMin,
                        'soil_ph_max' => $phMax,
                        'sunlight_hours_min' => $sunMin,
                        'sunlight_hours_max' => $sunMax,
                        'requires_good_drainage' => true,
                        'frost_tolerant' => $frost,
                    ];

                    // Preserve any previously populated values.
                    $updates = [];

                    foreach ($data as $field => $value) {
                        if ($profile->{$field} === null
                            && $value !== null) {
                            $updates[$field] = $value;
                        }
                    }

                    if ($updates !== []) {
                        DB::table('plant_growing_profiles')
                            ->where('id', $profile->id)
                            ->where('publication_status', 'draft')
                            ->update(array_merge($updates, [
                                'notes_ar' =>
                                    'تقديرات أولية غير معتمدة. '
                                    . 'تختلف حسب الصنف والمرحلة والموقع. '
                                    . $waterAr,
                                'notes_en' =>
                                    'Unverified preliminary estimates. '
                                    . 'Conditions vary by cultivar, stage and location. '
                                    . $waterEn,
                                'updated_at' => now(),
                            ]));
                    }

                    $this->fillInstructions(
                        'plant_irrigation_profiles',
                        $profile->id,
                        $waterAr,
                        $waterEn
                    );

                    $this->fillInstructions(
                        'plant_nutrition_profiles',
                        $profile->id,
                        $nutritionAr,
                        $nutritionEn
                    );
                }

                $processed++;
                $this->command->info(
                    "Prepared: {$scientificName}"
                );
            }

            $this->command->info(
                "Species processed: {$processed}"
            );
        });
    }

    private function fillInstructions(
        string $table,
        int $profileId,
        string $ar,
        string $en
    ): void {
        DB::table($table)
            ->where('plant_growing_profile_id', $profileId)
            ->where('publication_status', 'draft')
            ->whereNull('instructions_ar')
            ->whereNull('instructions_en')
            ->update([
                'instructions_ar' =>
                    'إرشادات أولية تحتاج مراجعة. ' . $ar,
                'instructions_en' =>
                    'Preliminary guidance requiring review. ' . $en,
                'updated_at' => now(),
            ]);
    }
}