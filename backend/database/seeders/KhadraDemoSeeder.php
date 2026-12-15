<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class KhadraDemoSeeder extends Seeder
{
    private function ensureRecord(
        string $table,
        array $identity,
        array $attributes
    ): int {
        $existing = DB::table($table)
            ->where($identity)
            ->first();

        if ($existing) {
            return (int) $existing->id;
        }

        return DB::table($table)->insertGetId(
            array_merge(
                $identity,
                $attributes,
                [
                    'public_id' => (string) Str::ulid(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            )
        );
    }

    public function run(): void
    {
        if (
            !app()->environment('local') ||
            DB::connection()->getDatabaseName() !== 'khadra'
        ) {
            throw new \RuntimeException(
                'Demo seeder is restricted to local khadra.'
            );
        }

        $password = getenv('KHADRA_DEMO_PASSWORD');

        if (!$password || strlen($password) < 12) {
            throw new \RuntimeException(
                'Set a demo password of at least 12 characters.'
            );
        }

        $role = DB::table('roles')
            ->where('name', 'customer')
            ->where('guard_name', 'web')
            ->first();

        if (!$role) {
            throw new \RuntimeException(
                'Existing customer role not found.'
            );
        }

        $unit = DB::table('units')
            ->where('is_active', true)
            ->where(function ($query) {
                $query->whereIn('code', ['piece', 'pcs', 'pc', 'unit', 'each'])
                    ->orWhere('name_en', 'Piece');
            })
            ->first();

        if (!$unit) {
            throw new \RuntimeException(
                'Existing piece unit not found.'
            );
        }

        $modelType = DB::table('model_has_roles')
            ->where('role_id', $role->id)
            ->value('model_type');

        if (!$modelType) {
            $modelType = config('auth.providers.users.model');
        }

        if (!$modelType || !class_exists($modelType)) {
            throw new \RuntimeException(
                'User model could not be resolved.'
            );
        }

        DB::transaction(function () use (
            $role,
            $unit,
            $modelType,
            $password
        ) {
            $names = [
                'أحمد المومني',
                'محمد العجلوني',
                'عمر القضاة',
                'خالد الزعبي',
                'يوسف العبادي',
                'علي الحراحشة',
                'حمزة بني حسن',
                'محمود الرواشدة',
                'أنس الشريدة',
                'يزن الخطيب',
                'سارة العمري',
                'هبة الزعبي',
                'نور العتوم',
                'ريم بني ياسين',
                'آية الربابعة',
                'لينا العزام',
                'مريم الشوابكة',
                'دانا العناسوة',
                'فرح الطوالبة',
                'رنا الكيلاني',
                'زيد الخصاونة',
                'معاذ الفريحات',
                'إبراهيم السرحان',
                'حسن الحسن',
                'مالك النجار',
                'ليان الشبول',
                'تالا العدوان',
                'جنى العجارمة',
                'رغد البطاينة',
                'ياسمين الحياري',
            ];

            $hash = Hash::make($password);

            foreach ($names as $index => $name) {
                $number = str_pad(
                    (string) ($index + 1),
                    3,
                    '0',
                    STR_PAD_LEFT
                );

                $email = "demo.customer{$number}@khadra.test";

                $existing = DB::table('users')
                    ->where('email', $email)
                    ->first();

                if ($existing) {
                    continue;
                }

                $userId = $this->ensureRecord(
                    'users',
                    ['email' => $email],
                    [
                        'name' => $name,
                        'password' => $hash,
                        'email_verified_at' => now(),
                        'status' => 'active',
                    ]
                );

                DB::table('model_has_roles')->insert([
                    'role_id' => $role->id,
                    'model_type' => $modelType,
                    'model_id' => $userId,
                ]);

                $this->ensureRecord(
                    'customers',
                    ['user_id' => $userId],
                    [
                        'customer_number' => "DEMO-C-{$number}",
                        'customer_type' => 'individual',
                        'status' => 'active',
                    ]
                );
            }

            $catalog = [
                [
                    'fruit-trees', 'الأشجار المثمرة', 'Fruit Trees',
                    [
                        ['زيتون', 'Olive Tree'],
                        ['ليمون', 'Lemon Tree'],
                        ['برتقال', 'Orange Tree'],
                        ['رمان', 'Pomegranate Tree'],
                        ['تين', 'Fig Tree'],
                        ['تفاح', 'Apple Tree'],
                        ['خوخ', 'Peach Tree'],
                        ['مشمش', 'Apricot Tree'],
                        ['لوز', 'Almond Tree'],
                        ['كرز', 'Cherry Tree'],
                    ],
                ],
                [
                    'indoor-plants', 'النباتات الداخلية', 'Indoor Plants',
                    [
                        ['مونستيرا', 'Monstera'],
                        ['بوتس', 'Pothos'],
                        ['سانسيفيريا', 'Snake Plant'],
                        ['زاميا', 'ZZ Plant'],
                        ['فيكس', 'Rubber Plant'],
                        ['دراسينا', 'Dracaena'],
                        ['أجلونيما', 'Aglaonema'],
                        ['زنبق السلام', 'Peace Lily'],
                        ['كلاثيا', 'Calathea'],
                        ['نبات العنكبوت', 'Spider Plant'],
                    ],
                ],
                [
                    'flowering-plants', 'نباتات الزينة المزهرة', 'Flowering Plants',
                    [
                        ['ورد جوري', 'Rose'],
                        ['ياسمين', 'Jasmine'],
                        ['جهنمية', 'Bougainvillea'],
                        ['جيرانيوم', 'Geranium'],
                        ['بيتونيا', 'Petunia'],
                        ['لافندر', 'Lavender'],
                        ['أقحوان', 'Chrysanthemum'],
                        ['غاردينيا', 'Gardenia'],
                        ['كركديه', 'Hibiscus'],
                        ['قرنفل', 'Carnation'],
                    ],
                ],
                [
                    'vegetable-seeds', 'بذور الخضراوات', 'Vegetable Seeds',
                    [
                        ['بذور بندورة', 'Tomato Seeds'],
                        ['بذور خيار', 'Cucumber Seeds'],
                        ['بذور فلفل', 'Pepper Seeds'],
                        ['بذور خس', 'Lettuce Seeds'],
                        ['بذور جزر', 'Carrot Seeds'],
                        ['بذور باذنجان', 'Eggplant Seeds'],
                        ['بذور كوسا', 'Zucchini Seeds'],
                        ['بذور بامية', 'Okra Seeds'],
                        ['بذور سبانخ', 'Spinach Seeds'],
                        ['بذور فجل', 'Radish Seeds'],
                    ],
                ],
                [
                    'bulbs', 'الأبصال والدرنات', 'Bulbs and Tubers',
                    [
                        ['نرجس', 'Daffodil Bulbs'],
                        ['توليب', 'Tulip Bulbs'],
                        ['زنبق', 'Lily Bulbs'],
                        ['فريزيا', 'Freesia Corms'],
                        ['جلاديولس', 'Gladiolus Corms'],
                        ['زعفران', 'Saffron Corms'],
                        ['داليا', 'Dahlia Tubers'],
                        ['هياسنت', 'Hyacinth Bulbs'],
                        ['أمارلس', 'Amaryllis Bulbs'],
                        ['مسك الروم', 'Tuberose'],
                    ],
                ],
                [
                    'herbs', 'النباتات العطرية', 'Aromatic Herbs',
                    [
                        ['نعناع', 'Mint'],
                        ['ريحان', 'Basil'],
                        ['زعتر', 'Thyme'],
                        ['إكليل الجبل', 'Rosemary'],
                        ['ميرمية', 'Sage'],
                        ['بقدونس', 'Parsley'],
                        ['كزبرة', 'Coriander'],
                        ['شبت', 'Dill'],
                        ['مليسة', 'Lemon Balm'],
                        ['بردقوش', 'Marjoram'],
                    ],
                ],
                [
                    'succulents', 'الصباريات والعصاريات', 'Cacti and Succulents',
                    [
                        ['ألوفيرا', 'Aloe Vera'],
                        ['إشيفيريا', 'Echeveria'],
                        ['هاورثيا', 'Haworthia'],
                        ['كراسولا', 'Jade Plant'],
                        ['سيدوم', 'Sedum'],
                        ['كالانشو', 'Kalanchoe'],
                        ['أغاف', 'Agave'],
                        ['صبار كروي', 'Barrel Cactus'],
                        ['أوبونتيا', 'Opuntia'],
                        ['ليثوبس', 'Lithops'],
                    ],
                ],
                [
                    'soil', 'التربة وبيئات الزراعة', 'Soil and Growing Media',
                    [
                        ['بيتموس', 'Peat Moss'],
                        ['كومبوست', 'Compost'],
                        ['بيرلايت', 'Perlite'],
                        ['فيرميكيولايت', 'Vermiculite'],
                        ['كوكوبيت', 'Coco Peat'],
                        ['تربة أصص', 'Potting Mix'],
                        ['تربة صباريات', 'Cactus Mix'],
                        ['لحاء أوركيد', 'Orchid Bark'],
                        ['حصى زراعي', 'Horticultural Gravel'],
                        ['رمل زراعي', 'Horticultural Sand'],
                    ],
                ],
                [
                    'garden-tools', 'الأدوات الزراعية', 'Garden Tools',
                    [
                        ['مقص تقليم', 'Pruning Shears'],
                        ['مجرفة يدوية', 'Hand Trowel'],
                        ['قفازات زراعية', 'Garden Gloves'],
                        ['مرش ماء', 'Watering Can'],
                        ['بخاخ يدوي', 'Hand Sprayer'],
                        ['شوكة زراعية', 'Garden Fork'],
                        ['منشار تقليم', 'Pruning Saw'],
                        ['مجرفة كبيرة', 'Garden Spade'],
                        ['مقياس حموضة', 'Soil pH Meter'],
                        ['مقياس رطوبة', 'Soil Moisture Meter'],
                    ],
                ],
                [
                    'pots-irrigation', 'الأصص وأنظمة الري', 'Pots and Irrigation',
                    [
                        ['أصيص فخاري', 'Terracotta Pot'],
                        ['أصيص بلاستيكي', 'Plastic Pot'],
                        ['أصيص معلق', 'Hanging Pot'],
                        ['صينية شتلات', 'Seedling Tray'],
                        ['حوض زراعة', 'Planter Box'],
                        ['خرطوم ري', 'Garden Hose'],
                        ['طقم ري بالتنقيط', 'Drip Irrigation Kit'],
                        ['مؤقت ري', 'Water Timer'],
                        ['رشاش حديقة', 'Garden Sprinkler'],
                        ['أصيص ذاتي الري', 'Self Watering Pot'],
                    ],
                ],
            ];

            $counter = 0;

            foreach ($catalog as $category) {
                [$slug, $ar, $en, $products] = $category;

                $categoryId = $this->ensureRecord(
                    'product_categories',
                    ['slug' => "demo-{$slug}"],
                    [
                        'name_ar' => $ar,
                        'name_en' => $en,
                        'is_active' => true,
                    ]
                );

                foreach ($products as [$nameAr, $nameEn]) {
                    $counter++;

                    $sku = 'DEMO-KH-' . str_pad(
                        (string) $counter,
                        4,
                        '0',
                        STR_PAD_LEFT
                    );

                    $productId = $this->ensureRecord(
                        'products',
                        [
                            'slug' => 'demo-' . Str::slug($nameEn),
                        ],
                        [
                            'product_category_id' => $categoryId,
                            'name_ar' => $nameAr,
                            'name_en' => $nameEn,
                            'description_ar' =>
                                "{$nameAr} ضمن تشكيلة خضراء التجريبية.",
                            'description_en' =>
                                "{$nameEn} from the Khadra demo collection.",
                            'status' => 'draft',
                        ]
                    );

                    $this->ensureRecord(
                        'product_variants',
                        ['sku' => $sku],
                        [
                            'product_id' => $productId,
                            'unit_id' => $unit->id,
                            'name_ar' => $nameAr,
                            'name_en' => $nameEn,
                            'is_active' => true,
                        ]
                    );
                }
            }
        });

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        $this->command->info('KHADRA DEMO DATA READY');

        $this->command->table(
            ['Table', 'Demo records'],
            [
                [
                    'Users',
                    DB::table('users')
                        ->where('email', 'like', 'demo.customer%@khadra.test')
                        ->count(),
                ],
                [
                    'Customers',
                    DB::table('customers')
                        ->where('customer_number', 'like', 'DEMO-C-%')
                        ->count(),
                ],
                [
                    'Categories',
                    DB::table('product_categories')
                        ->where('slug', 'like', 'demo-%')
                        ->count(),
                ],
                [
                    'Products',
                    DB::table('products')
                        ->where('slug', 'like', 'demo-%')
                        ->count(),
                ],
                [
                    'Variants',
                    DB::table('product_variants')
                        ->where('sku', 'like', 'DEMO-KH-%')
                        ->count(),
                ],
            ]
        );
    }
}