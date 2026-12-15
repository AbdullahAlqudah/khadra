<?php

namespace App\Modules\Commerce\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Database\UniqueConstraintViolationException;

class CatalogManagementController
{
    public function categories()
    {
        return response()->json([
            'data' => DB::table('product_categories')
                ->orderBy('name_en')
                ->paginate(100, [
                    'public_id',
                    'slug',
                    'name_ar',
                    'name_en',
                    'is_active',
                ]),
        ]);
    }

    public function units()
    {
        return response()->json([
            'data' => DB::table('units')
                ->where('is_active', true)
                ->orderBy('name_en')
                ->get([
                    'code',
                    'name_ar',
                    'name_en',
                    'symbol',
                ]),
        ]);
    }

    public function product(string $product)
    {
        $record = DB::table('products as p')
            ->join(
                'product_categories as c',
                'c.id',
                '=',
                'p.product_category_id'
            )
            ->where('p.public_id', $product)
            ->select([
                'p.id',
                'p.public_id',
                'p.slug',
                'p.name_ar',
                'p.name_en',
                'p.description_ar',
                'p.description_en',
                'p.status',
                'c.public_id as category_public_id',
            ])->first();

        abort_unless($record, 404);

        $record->variants = DB::table('product_variants as v')
            ->join('units as u', 'u.id', '=', 'v.unit_id')
            ->where('v.product_id', $record->id)
            ->orderBy('v.id')
            ->get([
                'v.public_id',
                'v.sku',
                'v.name_ar',
                'v.name_en',
                'v.is_active',
                'u.code as unit_code',
            ]);

        unset($record->id);

        return response()->json(['data' => $record]);
    }

    public function updateProduct(
        Request $request,
        string $product
    ) {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($product, $data) {
            $record = DB::table('products')
                ->where('public_id', $product)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            DB::table('products')
                ->where('id', $record->id)
                ->update([
                    ...$data,
                    'updated_at' => now(),
                ]);
        });

        return $this->product($product);
    }

    public function addVariant(
        Request $request,
        string $product
    ) {
        $data = $request->validate([
            'sku' => [
                'required',
                'alpha_dash:ascii',
                'max:80',
                'unique:product_variants,sku',
            ],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'unit_code' => [
                'required',
                'string',
                'max:30',
                Rule::exists('units', 'code')
                    ->where('is_active', true),
            ],
        ]);

        try {
            DB::transaction(function () use ($product, $data) {
                $record = DB::table('products')
                    ->where('public_id', $product)
                    ->lockForUpdate()
                    ->first();

                abort_unless($record, 404);

                $unit = DB::table('units')
                    ->where('code', $data['unit_code'])
                    ->where('is_active', true)
                    ->value('id');

                if (!$unit) {
                    $this->invalid('Choose an active unit.');
                }

                DB::table('product_variants')->insert([
                    'public_id' => (string) Str::ulid(),
                    'product_id' => $record->id,
                    'unit_id' => $unit,
                    'sku' => $data['sku'],
                    'name_ar' => $data['name_ar'],
                    'name_en' => $data['name_en'],
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->invalid('SKU already exists.');
        }

        return $this->product($product);
    }

    public function updateVariant(
        Request $request,
        string $product,
        string $variant
    ) {
        $data = $request->validate([
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
        ]);

        DB::transaction(function () use (
            $product,
            $variant,
            $data
        ) {
            $record = DB::table('products')
                ->where('public_id', $product)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $item = DB::table('product_variants')
                ->where('product_id', $record->id)
                ->where('public_id', $variant)
                ->lockForUpdate()
                ->first();

            abort_unless($item, 404);

            DB::table('product_variants')
                ->where('id', $item->id)
                ->update([
                    ...$data,
                    'updated_at' => now(),
                ]);
        });

        return $this->product($product);
    }

    public function attributes()
    {
        return response()->json([
            'data' => DB::table('product_attributes')
                ->orderBy('code')
                ->paginate(100, [
                    'public_id',
                    'code',
                    'name_ar',
                    'name_en',
                    'data_type',
                    'minimum_value',
                    'maximum_value',
                    'is_filterable',
                    'is_active',
                ]),
        ]);
    }

    public function createAttribute(Request $request)
    {
        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:80',
                'regex:/\A[a-z][a-z0-9_]*\z/',
                'unique:product_attributes,code',
            ],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'data_type' => [
                'required',
                Rule::in([
                    'number',
                    'text',
                    'boolean',
                    'select',
                    'date',
                ]),
            ],
            'minimum_value' => [
                'nullable', 'numeric',
                'min:-999999999999',
                'max:999999999999',
            ],
            'maximum_value' => [
                'nullable', 'numeric',
                'min:-999999999999',
                'max:999999999999',
            ],
            'is_filterable' => ['required', 'boolean'],
        ]);

        $min = $data['minimum_value'] ?? null;
        $max = $data['maximum_value'] ?? null;

        if ($data['data_type'] !== 'number'
            && ($min !== null || $max !== null)) {
            $this->invalid(
                'Numeric limits require a numeric attribute.'
            );
        }

        if ($min !== null && $max !== null && $min > $max) {
            $this->invalid('Invalid numeric range.');
        }

        $publicId = (string) Str::ulid();

        try {
            DB::table('product_attributes')->insert([
                ...$data,
                'public_id' => $publicId,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            $this->invalid('Attribute code already exists.');
        }

        return response()->json([
            'data' => ['public_id' => $publicId],
        ], 201);
    }

    public function addOption(
        Request $request,
        string $attribute
    ) {
        $data = $request->validate([
            'code' => [
                'required',
                'string',
                'max:80',
                'regex:/\A[a-z0-9_-]+\z/',
            ],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'sort_order' => [
                'nullable', 'integer', 'min:0', 'max:10000',
            ],
        ]);

        try {
            DB::transaction(function () use ($attribute, $data) {
                $record = DB::table('product_attributes')
                    ->where('public_id', $attribute)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->first();

                abort_unless($record, 404);

                if ($record->data_type !== 'select') {
                    $this->invalid(
                        'Options require a select attribute.'
                    );
                }

                DB::table('product_attribute_options')->insert([
                    ...$data,
                    'product_attribute_id' => $record->id,
                    'sort_order' => $data['sort_order'] ?? 0,
                    'is_active' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            $this->invalid('Option already exists.');
        }

        return response()->json([
            'message' => 'Option created.',
        ], 201);
    }

    public function assignAttribute(
        Request $request,
        string $category
    ) {
        $data = $request->validate([
            'attribute_public_id' => ['required', 'ulid'],
            'value_scope' => [
                'required',
                Rule::in(['product', 'variant']),
            ],
            'is_required' => ['required', 'boolean'],
            'sort_order' => [
                'required', 'integer', 'min:0', 'max:10000',
            ],
        ]);

        DB::transaction(function () use ($category, $data) {
            $record = DB::table('product_categories')
                ->where('public_id', $category)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $attribute = DB::table('product_attributes')
                ->where(
                    'public_id',
                    $data['attribute_public_id']
                )
                ->where('is_active', true)
                ->first();

            if (!$attribute) {
                $this->invalid('Invalid attribute.');
            }

            $key = [
                'product_category_id' => $record->id,
                'product_attribute_id' => $attribute->id,
            ];

            $existing = DB::table('category_attributes')
                ->where($key)
                ->first();

            if ($existing
                && $existing->value_scope !== $data['value_scope']) {
                $this->invalid(
                    'Changing an existing attribute scope requires a controlled migration.'
                );
            }

            $values = [
                'value_scope' => $data['value_scope'],
                'is_required' => $data['is_required'],
                'sort_order' => $data['sort_order'],
                'updated_at' => now(),
            ];

            if ($existing) {
                DB::table('category_attributes')
                    ->where('id', $existing->id)
                    ->update($values);
            } else {
                DB::table('category_attributes')->insert([
                    ...$key,
                    ...$values,
                    'created_at' => now(),
                ]);
            }
        });

        return response()->json([
            'message' => 'Category attribute saved.',
        ]);
    }

    public function verifyPlant(
        Request $request,
        string $product
    ) {
        $request->validate([
            'confirmed' => ['required', 'accepted'],
        ]);

        DB::transaction(function () use ($request, $product) {
            $record = DB::table('products')
                ->where('public_id', $product)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            $link = DB::table('product_plant_links')
                ->where('product_id', $record->id)
                ->lockForUpdate()
                ->first();

            if (!$link) {
                $this->invalid('No plant link exists.');
            }

            $species = DB::table('plant_species')
                ->where('id', $link->plant_species_id)
                ->where('is_active', true)
                ->where('publication_status', 'published')
                ->lockForUpdate()
                ->first();

            if (!$species) {
                $this->invalid(
                    'The scientific species must be published first.'
                );
            }

            if ($link->plant_variety_id !== null) {
                $valid = DB::table('plant_varieties')
                    ->where('id', $link->plant_variety_id)
                    ->where('plant_species_id', $species->id)
                    ->exists();

                if (!$valid) {
                    $this->invalid('Invalid plant variety.');
                }
            }

            DB::table('product_plant_links')
                ->where('id', $link->id)
                ->update([
                    'verification_status' => 'verified',
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'updated_at' => now(),
                ]);
        });

        return response()->json([
            'message' => 'Plant link verified.',
        ]);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'catalog' => [$message],
        ]);
    }
}