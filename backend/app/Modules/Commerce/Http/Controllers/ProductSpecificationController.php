<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProductSpecificationController extends Controller
{
    public function definitions(string $category): JsonResponse
    {
        $categoryId = DB::table('product_categories')
            ->where('public_id', $category)
            ->where('is_active', true)
            ->value('id');

        abort_unless($categoryId, 404);

        $attributes = DB::table('category_attributes as ca')
            ->join(
                'product_attributes as a',
                'a.id',
                '=',
                'ca.product_attribute_id'
            )
            ->where('ca.product_category_id', $categoryId)
            ->where('a.is_active', true)
            ->orderBy('ca.sort_order')
            ->select([
                'a.id',
                'a.public_id',
                'a.code',
                'a.name_ar',
                'a.name_en',
                'a.data_type',
                'a.minimum_value',
                'a.maximum_value',
                'a.is_filterable',
                'ca.value_scope',
                'ca.is_required',
            ])->get();

        foreach ($attributes as $attribute) {
            $attribute->options = DB::table(
                'product_attribute_options'
            )
                ->where(
                    'product_attribute_id',
                    $attribute->id
                )
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get([
                    'code',
                    'name_ar',
                    'name_en',
                ]);

            unset($attribute->id);
        }

        return response()->json([
            'data' => $attributes,
        ]);
    }

    public function products(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = DB::table('products as p')
            ->join(
                'product_categories as c',
                'c.id',
                '=',
                'p.product_category_id'
            )
            ->select([
                'p.public_id',
                'p.slug',
                'p.name_ar',
                'p.name_en',
                'p.status',
                'c.public_id as category_public_id',
                'c.name_ar as category_name_ar',
                'c.name_en as category_name_en',
            ]);

        if (!empty($data['search'])) {
            $search = '%' . $data['search'] . '%';

            $query->where(function ($q) use ($search) {
                $q->where('p.name_ar', 'like', $search)
                    ->orWhere('p.name_en', 'like', $search)
                    ->orWhere('p.slug', 'like', $search);
            });
        }

        return response()->json(
            $query->orderByDesc('p.id')
                ->paginate($data['per_page'] ?? 20)
        );
    }

    public function species(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:120'],
        ]);

        $query = DB::table('plant_species')
            ->where('is_active', true);

        if (!empty($data['search'])) {
            $search = '%' . $data['search'] . '%';

            $query->where(function ($q) use ($search) {
                $q->where('name_ar', 'like', $search)
                    ->orWhere('name_en', 'like', $search)
                    ->orWhere('scientific_name', 'like', $search);
            });
        }

        return response()->json(
            $query->orderBy('scientific_name')
                ->paginate(50, [
                    'public_id',
                    'scientific_name',
                    'name_ar',
                    'name_en',
                    'plant_type',
                    'publication_status',
                ])
        );
    }

    public function speciesDetails(string $species): JsonResponse
    {
        $record = DB::table('plant_species')
            ->where('public_id', $species)
            ->where('is_active', true)
            ->first();

        abort_unless($record, 404);

        $profiles = DB::table('plant_growing_profiles')
            ->where('plant_species_id', $record->id)
            ->get([
                'public_id',
                'growing_environment',
                'temperature_min_c',
                'temperature_max_c',
                'temperature_optimal_c',
                'soil_ph_min',
                'soil_ph_max',
                'sunlight_hours_min',
                'sunlight_hours_max',
                'requires_good_drainage',
                'frost_tolerant',
                'notes_ar',
                'notes_en',
                'publication_status',
            ]);

        $varieties = DB::table('plant_varieties')
            ->where('plant_species_id', $record->id)
            ->get([
                'public_id',
                'name_ar',
                'name_en',
            ]);

        return response()->json([
            'data' => [
                'species' => [
                    'public_id' => $record->public_id,
                    'scientific_name' => $record->scientific_name,
                    'name_ar' => $record->name_ar,
                    'name_en' => $record->name_en,
                    'publication_status' => $record->publication_status,
                ],
                'varieties' => $varieties,
                'growing_profiles' => $profiles,
            ],
        ]);
    }

    public function show(string $product): JsonResponse
    {
        $record = DB::table('products')
            ->where('public_id', $product)
            ->first();

        abort_unless($record, 404);

        $category = DB::table('product_categories')
            ->where('id', $record->product_category_id)
            ->value('public_id');

        $variants = DB::table('product_variants')
            ->where('product_id', $record->id)
            ->get([
                'public_id',
                'sku',
                'name_ar',
                'name_en',
                'is_active',
            ]);

        $link = DB::table('product_plant_links as l')
            ->join(
                'plant_species as s',
                's.id',
                '=',
                'l.plant_species_id'
            )
            ->leftJoin(
                'plant_varieties as v',
                'v.id',
                '=',
                'l.plant_variety_id'
            )
            ->where('l.product_id', $record->id)
            ->select([
                's.public_id as species_public_id',
                's.scientific_name',
                'v.public_id as variety_public_id',
                'l.verification_status',
            ])->first();

        $values = DB::table('product_attribute_values as av')
            ->join(
                'product_attributes as a',
                'a.id',
                '=',
                'av.product_attribute_id'
            )
            ->leftJoin(
                'product_attribute_options as o',
                'o.id',
                '=',
                'av.option_id'
            )
            ->where('av.product_id', $record->id)
            ->get([
                'a.code',
                'o.code as option_code',
                'av.value_text_ar',
                'av.value_text_en',
                'av.value_number',
                'av.value_boolean',
                'av.value_date',
            ]);

        $variantValues = DB::table(
            'product_variant_attribute_values as av'
        )
            ->join(
                'product_variants as v',
                'v.id',
                '=',
                'av.product_variant_id'
            )
            ->join(
                'product_attributes as a',
                'a.id',
                '=',
                'av.product_attribute_id'
            )
            ->leftJoin(
                'product_attribute_options as o',
                'o.id',
                '=',
                'av.option_id'
            )
            ->where('v.product_id', $record->id)
            ->get([
                'v.public_id as variant_public_id',
                'a.code',
                'o.code as option_code',
                'av.value_text_ar',
                'av.value_text_en',
                'av.value_number',
                'av.value_boolean',
                'av.value_date',
            ]);

        return response()->json([
            'data' => [
                'public_id' => $record->public_id,
                'name_ar' => $record->name_ar,
                'name_en' => $record->name_en,
                'status' => $record->status,
                'category_public_id' => $category,
                'variants' => $variants,
                'plant' => $link,
                'attributes' => $values,
                'variant_attributes' => $variantValues,
            ],
        ]);
    }

    public function savePlant(
        Request $request,
        string $product
    ): JsonResponse {
        $data = $request->validate([
            'species_public_id' => ['required', 'ulid'],
            'variety_public_id' => ['nullable', 'ulid'],
        ]);

        DB::transaction(function () use ($data, $product) {
            $record = DB::table('products')
                ->where('public_id', $product)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $species = DB::table('plant_species')
                ->where(
                    'public_id',
                    $data['species_public_id']
                )
                ->where('is_active', true)
                ->first();

            if (!$species) {
                $this->invalid('Invalid plant species.');
            }

            $varietyId = null;

            if (!empty($data['variety_public_id'])) {
                $varietyId = DB::table('plant_varieties')
                    ->where(
                        'public_id',
                        $data['variety_public_id']
                    )
                    ->where('plant_species_id', $species->id)
                    ->value('id');

                if (!$varietyId) {
                    $this->invalid(
                        'Variety does not belong to the species.'
                    );
                }
            }

            $existing = DB::table('product_plant_links')
                ->where('product_id', $record->id)
                ->first();

            if ($existing
                && (int) $existing->plant_species_id === (int) $species->id
                && (int) $existing->plant_variety_id === (int) $varietyId) {
                return;
            }

            $values = [
                'plant_species_id' => $species->id,
                'plant_variety_id' => $varietyId,
                'verification_status' => 'pending',
                'verified_by' => null,
                'verified_at' => null,
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('product_plant_links')
                    ->where('id', $existing->id)
                    ->update($values);
            } else {
                DB::table('product_plant_links')->insert(
                    array_merge($values, [
                        'product_id' => $record->id,
                        'created_at' => now(),
                    ])
                );
            }
        });

        return $this->show($product);
    }

    public function saveValues(
        Request $request,
        string $product
    ): JsonResponse {
        $data = $request->validate([
            'values' => ['required', 'array', 'min:1', 'max:100'],
            'values.*.code' => ['required', 'string', 'max:80'],
            'values.*.variant_public_id' => ['nullable', 'ulid'],
            'values.*.value' => ['present'],
        ]);

        DB::transaction(function () use ($data, $product) {
            $record = DB::table('products')
                ->where('public_id', $product)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $seen = [];

            foreach ($data['values'] as $item) {
                $attribute = DB::table('category_attributes as ca')
                    ->join(
                        'product_attributes as a',
                        'a.id',
                        '=',
                        'ca.product_attribute_id'
                    )
                    ->where(
                        'ca.product_category_id',
                        $record->product_category_id
                    )
                    ->where('a.code', $item['code'])
                    ->where('a.is_active', true)
                    ->select([
                        'a.*',
                        'ca.value_scope',
                        'ca.is_required',
                    ])->first();

                if (!$attribute) {
                    $this->invalid(
                        'Attribute is not allowed for this category.'
                    );
                }

                $variant = $item['variant_public_id'] ?? null;

                $unique = $item['code'] . ':' . ($variant ?? '');

                if (isset($seen[$unique])) {
                    $this->invalid('Duplicate attribute value.');
                }

                $seen[$unique] = true;

                if ($attribute->value_scope === 'variant') {
                    if (!$variant) {
                        $this->invalid('Variant is required.');
                    }

                    $variantId = DB::table('product_variants')
                        ->where('public_id', $variant)
                        ->where('product_id', $record->id)
                        ->value('id');

                    if (!$variantId) {
                        $this->invalid(
                            'Variant does not belong to product.'
                        );
                    }

                    $table = 'product_variant_attribute_values';
                    $key = ['product_variant_id' => $variantId];

                } elseif ($attribute->value_scope === 'product') {
                    if ($variant) {
                        $this->invalid(
                            'Product attribute cannot target a variant.'
                        );
                    }

                    $table = 'product_attribute_values';
                    $key = ['product_id' => $record->id];

                } else {
                    $this->invalid('Unsupported attribute scope.');
                }

                $key['product_attribute_id'] = $attribute->id;

                if ($item['value'] === null) {
                    if ($attribute->is_required) {
                        $this->invalid('Required attribute cannot be cleared.');
                    }

                    DB::table($table)->where($key)->delete();
                    continue;
                }

                $values = $this->normalize(
                    $attribute,
                    $item['value']
                );

                $existing = DB::table($table)
                    ->where($key)->first();

                $values['updated_at'] = now();

                if ($existing) {
                    DB::table($table)
                        ->where('id', $existing->id)
                        ->update($values);
                } else {
                    DB::table($table)->insert(
                        array_merge($key, $values, [
                            'created_at' => now(),
                        ])
                    );
                }
            }
        });

        return $this->show($product);
    }

    private function normalize(
        object $attribute,
        mixed $value
    ): array {
        $result = [
            'option_id' => null,
            'value_text_ar' => null,
            'value_text_en' => null,
            'value_number' => null,
            'value_boolean' => null,
            'value_date' => null,
        ];

        switch ($attribute->data_type) {
            case 'number':
                if (!is_numeric($value)
                    || !is_finite((float) $value)
                    || abs((float) $value) >= 1000000000000
                    || ($attribute->minimum_value !== null
                        && $value < $attribute->minimum_value)
                    || ($attribute->maximum_value !== null
                        && $value > $attribute->maximum_value)) {
                    $this->invalid('Invalid numeric value.');
                }

                $result['value_number'] = $value;
                break;

            case 'boolean':
                if (!is_bool($value)) {
                    $this->invalid('Expected boolean value.');
                }

                $result['value_boolean'] = $value;
                break;

            case 'select':
                if (!is_string($value)) {
                    $this->invalid('Expected option code.');
                }

                $option = DB::table('product_attribute_options')
                    ->where(
                        'product_attribute_id',
                        $attribute->id
                    )
                    ->where('code', $value)
                    ->where('is_active', true)
                    ->value('id');

                if (!$option) {
                    $this->invalid('Invalid option.');
                }

                $result['option_id'] = $option;
                break;

            case 'text':
                if (!is_array($value)) {
                    $this->invalid('Expected bilingual text.');
                }

                $text = validator($value, [
                    'ar' => ['required', 'string', 'max:2000'],
                    'en' => ['required', 'string', 'max:2000'],
                ])->validate();

                $result['value_text_ar'] = $text['ar'];
                $result['value_text_en'] = $text['en'];
                break;

            case 'date':
                $date = validator(
                    ['value' => $value],
                    ['value' => ['required', 'date_format:Y-m-d']]
                )->validate();

                $result['value_date'] = $date['value'];
                break;

            default:
                $this->invalid('Unsupported attribute type.');
        }

        return $result;
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'specifications' => [$message],
        ]);
    }
}