<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

class KhadraProductSpecificationSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local')
            || DB::connection()->getDatabaseName() !== 'khadra') {
            throw new RuntimeException('Local khadra database only.');
        }

        foreach ([
            'product_attributes',
            'product_attribute_options',
            'category_attributes',
            'product_plant_links',
            'plant_families',
            'plant_species',
            'plant_growing_profiles',
        ] as $table) {
            if (!Schema::hasTable($table)) {
                throw new RuntimeException("Missing table: {$table}");
            }
        }

        DB::transaction(function () {
            $this->seedAttributes();
            $this->seedCategories();
            $this->seedPlants();
            $this->seedReferenceData();
        });

        foreach ([
            'product_attributes',
            'product_attribute_options',
            'category_attributes',
            'product_plant_links',
            'plant_families',
            'plant_species',
            'plant_growing_profiles',
            'soil_types',
            'climate_zones',
        ] as $table) {
            $this->command->info(
                $table . ': ' . DB::table($table)->count()
            );
        }
    }

    private function ensure(
        string $table,
        array $key,
        array $values,
        bool $publicId = false
    ): int {
        $existing = DB::table($table)->where($key)->first();

        if ($existing) {
            return (int) $existing->id;
        }

        return DB::table($table)->insertGetId(array_merge(
            $key,
            $values,
            $publicId ? ['public_id' => (string) Str::ulid()] : [],
            [
                'created_at' => now(),
                'updated_at' => now(),
            ]
        ));
    }

    private function seedAttributes(): void
    {
        $attributes = [
            ['plant_age_months', 'عمر النبات بالأشهر', 'Plant age (months)', 'number', 0, null],
            ['plant_height_cm', 'ارتفاع النبات سم', 'Plant height (cm)', 'number', 0, null],
            ['pot_diameter_cm', 'قطر الأصيص سم', 'Pot diameter (cm)', 'number', 0, null],
            ['root_ball_cm', 'قطر كتلة الجذور سم', 'Root ball diameter (cm)', 'number', 0, null],
            ['is_grafted', 'مطعم', 'Grafted', 'boolean', null, null],
            ['rootstock', 'الأصل النباتي', 'Rootstock', 'text', null, null],
            ['flower_color', 'لون الأزهار', 'Flower color', 'select', null, null],
            ['leaf_color', 'لون الأوراق', 'Leaf color', 'text', null, null],
            ['growth_habit', 'شكل النمو', 'Growth habit', 'select', null, null],
            ['plant_form', 'شكل المنتج النباتي', 'Plant form', 'select', null, null],
            ['net_weight_g', 'الوزن الصافي غرام', 'Net weight (g)', 'number', 0, null],
            ['volume_l', 'الحجم لتر', 'Volume (L)', 'number', 0, null],
            ['package_count', 'عدد القطع', 'Package count', 'number', 1, null],
            ['seed_count', 'عدد البذور', 'Seed count', 'number', 1, null],
            ['germination_percent', 'نسبة الإنبات', 'Germination (%)', 'number', 0, 100],
            ['seed_purity_percent', 'نقاوة البذور', 'Seed purity (%)', 'number', 0, 100],
            ['production_date', 'تاريخ الإنتاج', 'Production date', 'date', null, null],
            ['expiry_date', 'تاريخ الانتهاء', 'Expiry date', 'date', null, null],
            ['lot_number', 'رقم التشغيلة', 'Lot number', 'text', null, null],
            ['organic_certified', 'عضوي معتمد', 'Certified organic', 'boolean', null, null],
            ['soil_ph', 'حموضة الوسط الزراعي', 'Growing medium pH', 'number', 0, 14],
            ['organic_matter_percent', 'نسبة المادة العضوية', 'Organic matter (%)', 'number', 0, 100],
            ['ec_ds_m', 'التوصيل الكهربائي', 'EC (dS/m)', 'number', 0, null],
            ['composition', 'التركيب', 'Composition', 'text', null, null],
            ['nitrogen_percent', 'نسبة النيتروجين', 'Nitrogen (%)', 'number', 0, 100],
            ['phosphorus_percent', 'نسبة P2O5', 'P2O5 (%)', 'number', 0, 100],
            ['potassium_percent', 'نسبة K2O', 'K2O (%)', 'number', 0, 100],
            ['fertilizer_form', 'شكل السماد', 'Fertilizer form', 'select', null, null],
            ['material', 'المادة المصنعة', 'Material', 'select', null, null],
            ['color', 'اللون', 'Color', 'text', null, null],
            ['brand', 'العلامة التجارية', 'Brand', 'text', null, null],
            ['model', 'الموديل', 'Model', 'text', null, null],
            ['length_cm', 'الطول سم', 'Length (cm)', 'number', 0, null],
            ['width_cm', 'العرض سم', 'Width (cm)', 'number', 0, null],
            ['height_cm', 'الارتفاع سم', 'Height (cm)', 'number', 0, null],
            ['diameter_mm', 'القطر ملم', 'Diameter (mm)', 'number', 0, null],
            ['pressure_bar', 'ضغط التشغيل بار', 'Operating pressure (bar)', 'number', 0, null],
            ['flow_l_h', 'التدفق لتر بالساعة', 'Flow (L/h)', 'number', 0, null],
            ['power_w', 'القدرة واط', 'Power (W)', 'number', 0, null],
            ['warranty_months', 'الضمان بالأشهر', 'Warranty (months)', 'number', 0, null],
            ['has_drainage_holes', 'فتحات تصريف', 'Drainage holes', 'boolean', null, null],
            ['country_of_origin', 'بلد المنشأ', 'Country of origin', 'text', null, null],
            ['usage_instructions', 'تعليمات الاستخدام', 'Usage instructions', 'text', null, null],
            ['storage_instructions', 'تعليمات التخزين', 'Storage instructions', 'text', null, null],
        ];

        foreach ($attributes as [$code, $ar, $en, $type, $min, $max]) {
            $this->ensure('product_attributes', [
                'code' => $code,
            ], [
                'name_ar' => $ar,
                'name_en' => $en,
                'data_type' => $type,
                'minimum_value' => $min,
                'maximum_value' => $max,
                'is_filterable' => in_array(
                    $type,
                    ['number', 'select', 'boolean'],
                    true
                ),
                'is_active' => true,
            ], true);
        }

        $options = [
            'flower_color' => [
                ['white', 'أبيض', 'White'],
                ['red', 'أحمر', 'Red'],
                ['pink', 'وردي', 'Pink'],
                ['yellow', 'أصفر', 'Yellow'],
                ['purple', 'بنفسجي', 'Purple'],
                ['orange', 'برتقالي', 'Orange'],
                ['blue', 'أزرق', 'Blue'],
                ['mixed', 'متعدد الألوان', 'Mixed'],
            ],
            'growth_habit' => [
                ['tree', 'شجرة', 'Tree'],
                ['shrub', 'شجيرة', 'Shrub'],
                ['climbing', 'متسلق', 'Climbing'],
                ['upright', 'قائم', 'Upright'],
                ['trailing', 'متدلي', 'Trailing'],
                ['rosette', 'وردي الشكل', 'Rosette'],
                ['ground_cover', 'غطاء أرضي', 'Ground cover'],
            ],
            'plant_form' => [
                ['seed', 'بذور', 'Seeds'],
                ['seedling', 'شتلة', 'Seedling'],
                ['potted', 'نبات بأصيص', 'Potted plant'],
                ['bare_root', 'جذور عارية', 'Bare root'],
                ['bulb', 'بصلة', 'Bulb'],
                ['corm', 'كورمة', 'Corm'],
                ['tuber', 'درنة', 'Tuber'],
                ['cutting', 'عقلة', 'Cutting'],
            ],
            'fertilizer_form' => [
                ['liquid', 'سائل', 'Liquid'],
                ['granular', 'حبيبات', 'Granular'],
                ['powder', 'مسحوق', 'Powder'],
                ['pellet', 'كريات', 'Pellets'],
            ],
            'material' => [
                ['plastic', 'بلاستيك', 'Plastic'],
                ['terracotta', 'فخار', 'Terracotta'],
                ['ceramic', 'سيراميك', 'Ceramic'],
                ['wood', 'خشب', 'Wood'],
                ['steel', 'فولاذ', 'Steel'],
                ['aluminum', 'ألمنيوم', 'Aluminum'],
                ['rubber', 'مطاط', 'Rubber'],
                ['fabric', 'قماش', 'Fabric'],
                ['mixed', 'مواد متعددة', 'Mixed materials'],
            ],
        ];

        foreach ($options as $attribute => $items) {
            $attributeId = DB::table('product_attributes')
                ->where('code', $attribute)->value('id');

            foreach ($items as $index => [$code, $ar, $en]) {
                $this->ensure('product_attribute_options', [
                    'product_attribute_id' => $attributeId,
                    'code' => $code,
                ], [
                    'name_ar' => $ar,
                    'name_en' => $en,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                ]);
            }
        }
    }

    private function seedCategories(): void
    {
        $plant = [
            'plant_age_months',
            'plant_height_cm',
            'pot_diameter_cm',
            'root_ball_cm',
            'plant_form',
        ];

        $groups = [
            'demo-fruit-trees' => array_merge($plant, [
                'is_grafted', 'rootstock', 'growth_habit',
            ]),
            'demo-indoor-plants' => array_merge($plant, [
                'leaf_color', 'growth_habit',
            ]),
            'demo-flowering-plants' => array_merge($plant, [
                'flower_color', 'growth_habit',
            ]),
            'demo-vegetable-seeds' => [
                'net_weight_g', 'seed_count',
                'germination_percent', 'seed_purity_percent',
                'production_date', 'expiry_date', 'lot_number',
                'organic_certified', 'storage_instructions',
                'plant_form',
            ],
            'demo-bulbs' => [
                'plant_form', 'diameter_mm', 'package_count',
                'net_weight_g', 'flower_color',
                'storage_instructions',
            ],
            'demo-herbs' => array_merge($plant, [
                'organic_certified', 'net_weight_g',
            ]),
            'demo-succulents' => array_merge($plant, [
                'growth_habit', 'flower_color',
            ]),
            'demo-soil' => [
                'net_weight_g', 'volume_l', 'soil_ph',
                'ec_ds_m', 'organic_matter_percent',
                'composition', 'organic_certified',
            ],
            'demo-garden-tools' => [
                'material', 'brand', 'model',
                'length_cm', 'width_cm', 'net_weight_g',
                'power_w', 'warranty_months',
            ],
            'demo-pots-irrigation' => [
                'material', 'color', 'volume_l',
                'diameter_mm', 'length_cm', 'width_cm',
                'height_cm', 'pressure_bar', 'flow_l_h',
                'has_drainage_holes', 'brand',
                'warranty_months',
            ],
        ];

        foreach ($groups as $slug => $codes) {
            $categoryId = DB::table('product_categories')
                ->where('slug', $slug)->value('id');

            if (!$categoryId) {
                throw new RuntimeException(
                    "Missing demo category: {$slug}"
                );
            }

            $codes = array_unique(array_merge($codes, [
                'country_of_origin',
                'usage_instructions',
            ]));

            foreach (array_values($codes) as $index => $code) {
                $attributeId = DB::table('product_attributes')
                    ->where('code', $code)->value('id');

                $scope = in_array($code, [
                    'plant_age_months',
                    'plant_height_cm',
                    'pot_diameter_cm',
                    'root_ball_cm',
                    'net_weight_g',
                    'volume_l',
                    'package_count',
                    'seed_count',
                    'length_cm',
                    'width_cm',
                    'height_cm',
                    'diameter_mm',
                ], true) ? 'variant' : 'product';

                $this->ensure('category_attributes', [
                    'product_category_id' => $categoryId,
                    'product_attribute_id' => $attributeId,
                ], [
                    'value_scope' => $scope,
                    'is_required' => false,
                    'sort_order' => $index + 1,
                ]);
            }
        }
    }

    private function seedPlants(): void
    {
        // Candidate taxonomy only.
        // Generic names that do not identify a species
        // are intentionally excluded.

        $plants = [
            ['olive-tree', 'Olea europaea', 'Oleaceae', 'زيتون', 'Olive', 'fruit_tree', 'outdoor'],
            ['lemon-tree', 'Citrus limon', 'Rutaceae', 'ليمون', 'Lemon', 'fruit_tree', 'outdoor'],
            ['orange-tree', 'Citrus sinensis', 'Rutaceae', 'برتقال', 'Orange', 'fruit_tree', 'outdoor'],
            ['pomegranate-tree', 'Punica granatum', 'Lythraceae', 'رمان', 'Pomegranate', 'fruit_tree', 'outdoor'],
            ['fig-tree', 'Ficus carica', 'Moraceae', 'تين', 'Fig', 'fruit_tree', 'outdoor'],
            ['apple-tree', 'Malus domestica', 'Rosaceae', 'تفاح', 'Apple', 'fruit_tree', 'outdoor'],
            ['peach-tree', 'Prunus persica', 'Rosaceae', 'دراق', 'Peach', 'fruit_tree', 'outdoor'],
            ['apricot-tree', 'Prunus armeniaca', 'Rosaceae', 'مشمش', 'Apricot', 'fruit_tree', 'outdoor'],
            ['almond-tree', 'Prunus dulcis', 'Rosaceae', 'لوز', 'Almond', 'fruit_tree', 'outdoor'],

            ['pothos', 'Epipremnum aureum', 'Araceae', 'بوتس', 'Pothos', 'ornamental', 'indoor'],
            ['snake-plant', 'Dracaena trifasciata', 'Asparagaceae', 'سانسيفيريا', 'Snake plant', 'ornamental', 'indoor'],
            ['zz-plant', 'Zamioculcas zamiifolia', 'Araceae', 'زاميا', 'ZZ plant', 'ornamental', 'indoor'],
            ['rubber-plant', 'Ficus elastica', 'Moraceae', 'فيكس مطاط', 'Rubber plant', 'ornamental', 'indoor'],
            ['spider-plant', 'Chlorophytum comosum', 'Asparagaceae', 'نبات العنكبوت', 'Spider plant', 'ornamental', 'indoor'],

            ['carnation', 'Dianthus caryophyllus', 'Caryophyllaceae', 'قرنفل', 'Carnation', 'ornamental', 'outdoor'],

            ['tomato-seeds', 'Solanum lycopersicum', 'Solanaceae', 'بندورة', 'Tomato', 'vegetable', 'outdoor'],
            ['cucumber-seeds', 'Cucumis sativus', 'Cucurbitaceae', 'خيار', 'Cucumber', 'vegetable', 'outdoor'],
            ['lettuce-seeds', 'Lactuca sativa', 'Asteraceae', 'خس', 'Lettuce', 'vegetable', 'outdoor'],
            ['carrot-seeds', 'Daucus carota', 'Apiaceae', 'جزر', 'Carrot', 'vegetable', 'outdoor'],
            ['eggplant-seeds', 'Solanum melongena', 'Solanaceae', 'باذنجان', 'Eggplant', 'vegetable', 'outdoor'],
            ['zucchini-seeds', 'Cucurbita pepo', 'Cucurbitaceae', 'كوسا', 'Zucchini', 'vegetable', 'outdoor'],
            ['okra-seeds', 'Abelmoschus esculentus', 'Malvaceae', 'بامية', 'Okra', 'vegetable', 'outdoor'],
            ['spinach-seeds', 'Spinacia oleracea', 'Amaranthaceae', 'سبانخ', 'Spinach', 'vegetable', 'outdoor'],
            ['radish-seeds', 'Raphanus sativus', 'Brassicaceae', 'فجل', 'Radish', 'vegetable', 'outdoor'],

            ['saffron-corms', 'Crocus sativus', 'Iridaceae', 'زعفران', 'Saffron', 'herb', 'outdoor'],
            ['tuberose', 'Agave amica', 'Asparagaceae', 'مسك الروم', 'Tuberose', 'ornamental', 'outdoor'],

            ['rosemary', 'Salvia rosmarinus', 'Lamiaceae', 'إكليل الجبل', 'Rosemary', 'herb', 'outdoor'],
            ['parsley', 'Petroselinum crispum', 'Apiaceae', 'بقدونس', 'Parsley', 'herb', 'outdoor'],
            ['coriander', 'Coriandrum sativum', 'Apiaceae', 'كزبرة', 'Coriander', 'herb', 'outdoor'],
            ['dill', 'Anethum graveolens', 'Apiaceae', 'شبت', 'Dill', 'herb', 'outdoor'],
            ['lemon-balm', 'Melissa officinalis', 'Lamiaceae', 'مليسة', 'Lemon balm', 'herb', 'outdoor'],
            ['marjoram', 'Origanum majorana', 'Lamiaceae', 'بردقوش', 'Marjoram', 'herb', 'outdoor'],

            ['aloe-vera', 'Aloe vera', 'Asphodelaceae', 'ألوفيرا', 'Aloe vera', 'succulent', 'container'],
            ['jade-plant', 'Crassula ovata', 'Crassulaceae', 'نبات اليشم', 'Jade plant', 'succulent', 'container'],
        ];

        $families = [
            'Oleaceae' => 'الزيتونية',
            'Rutaceae' => 'السذابية',
            'Lythraceae' => 'الخثرية',
            'Moraceae' => 'التوتية',
            'Rosaceae' => 'الوردية',
            'Araceae' => 'اللوفية',
            'Asparagaceae' => 'الهليونية',
            'Caryophyllaceae' => 'القرنفلية',
            'Solanaceae' => 'الباذنجانية',
            'Cucurbitaceae' => 'القرعية',
            'Asteraceae' => 'النجمية',
            'Apiaceae' => 'الخيمية',
            'Malvaceae' => 'الخبازية',
            'Amaranthaceae' => 'القطيفية',
            'Brassicaceae' => 'الصليبية',
            'Iridaceae' => 'السوسنية',
            'Lamiaceae' => 'الشفوية',
            'Asphodelaceae' => 'البروقية',
            'Crassulaceae' => 'المخلدية',
        ];

        foreach ($plants as [$slug, $scientific, $family, $ar, $en, $type, $environment]) {
            $product = DB::table('products')
                ->where('slug', 'demo-' . $slug)->first();

            if (!$product) {
                continue;
            }

            $familyId = $this->ensure('plant_families', [
                'scientific_name' => $family,
            ], [
                'name_ar' => $families[$family] ?? $family,
                'name_en' => $family,
                'is_active' => true,
            ], true);

            $speciesId = $this->ensure('plant_species', [
                'scientific_name' => $scientific,
            ], [
                'plant_family_id' => $familyId,
                'slug' => Str::slug($scientific),
                'name_ar' => $ar,
                'name_en' => $en,
                'plant_type' => $type,
                'publication_status' => 'draft',
                'is_active' => true,
            ], true);

            $this->ensure('product_plant_links', [
                'product_id' => $product->id,
            ], [
                'plant_species_id' => $speciesId,
                'plant_variety_id' => null,
                'verification_status' => 'pending',
            ]);

            $this->ensure('plant_growing_profiles', [
                'plant_species_id' => $speciesId,
                'plant_variety_id' => null,
                'growing_environment' => $environment,
            ], [
                'publication_status' => 'draft',
                'notes_ar' => 'ملف أولي يحتاج إلى مصادر علمية ومراجعة مختص.',
                'notes_en' => 'Draft profile awaiting scientific sources and specialist review.',
            ], true);
        }
    }

    private function seedReferenceData(): void
    {
        $soils = [
            ['sandy', 'تربة رملية', 'Sandy soil'],
            ['clay', 'تربة طينية', 'Clay soil'],
            ['silt', 'تربة غرينية', 'Silty soil'],
            ['loam', 'تربة لومية', 'Loamy soil'],
            ['sandy-loam', 'تربة لومية رملية', 'Sandy loam'],
            ['clay-loam', 'تربة لومية طينية', 'Clay loam'],
            ['silt-loam', 'تربة لومية غرينية', 'Silt loam'],
            ['soilless', 'وسط زراعي دون تربة', 'Soilless medium'],
        ];

        foreach ($soils as [$code, $ar, $en]) {
            $this->ensure('soil_types', [
                'code' => $code,
            ], [
                'name_ar' => $ar,
                'name_en' => $en,
                'is_active' => true,
            ], true);
        }

        $climates = [
            ['Csa', 'متوسطي حار صيفا', 'Hot-summer Mediterranean'],
            ['Csb', 'متوسطي معتدل صيفا', 'Warm-summer Mediterranean'],
            ['BSh', 'شبه جاف حار', 'Hot semi-arid'],
            ['BSk', 'شبه جاف بارد', 'Cold semi-arid'],
            ['BWh', 'صحراوي حار', 'Hot desert'],
            ['BWk', 'صحراوي بارد', 'Cold desert'],
            ['Af', 'استوائي مطير', 'Tropical rainforest'],
            ['Cfa', 'شبه استوائي رطب', 'Humid subtropical'],
        ];

        foreach ($climates as [$code, $ar, $en]) {
            $this->ensure('climate_zones', [
                'code' => $code,
            ], [
                'classification_system' => 'Koppen-Geiger',
                'name_ar' => $ar,
                'name_en' => $en,
                'is_active' => true,
            ], true);
        }
    }
}