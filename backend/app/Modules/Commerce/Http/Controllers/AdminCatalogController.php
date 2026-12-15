<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminCatalogController
{
    public function storeCategory(Request $request)
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:product_categories,slug'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'parent_public_id' => ['nullable', 'ulid', 'exists:product_categories,public_id'],
        ]);
        $publicId = (string) Str::ulid();
        $parent = DB::table('product_categories')->where('public_id', $data['parent_public_id'] ?? null)->value('id');

        try {
            DB::table('product_categories')->insert([
                ...Arr::except($data, ['parent_public_id']), 'public_id' => $publicId, 'parent_id' => $parent,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['slug' => 'This category slug is already in use.']);
        }

        return ApiResponse::success(['public_id' => $publicId], status: 201);
    }

    public function storeProduct(Request $request)
    {
        $data = $request->validate([
            'category_public_id' => ['required', 'ulid'],
            'slug' => ['required', 'string', 'max:120', 'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', 'unique:products,slug'],
            'name_ar' => ['required', 'string', 'max:150'],
            'name_en' => ['required', 'string', 'max:150'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'variants' => ['required', 'array', 'min:1', 'max:50'],
            'variants.*' => ['required', 'array:sku,name_ar,name_en,unit_code'],
            'variants.*.sku' => ['required', 'alpha_dash:ascii', 'max:80', 'distinct:ignore_case', 'unique:product_variants,sku'],
            'variants.*.name_ar' => ['required', 'string', 'max:150'],
            'variants.*.name_en' => ['required', 'string', 'max:150'],
            'variants.*.unit_code' => ['required', 'string', 'max:30', Rule::exists('units', 'code')->where('is_active', true)],
        ]);

        try {
            $publicId = DB::transaction(function () use ($data) {
                $category = DB::table('product_categories')->where('is_active', true)
                    ->where('public_id', $data['category_public_id'])->value('id');
                if ($category === null) {
                    throw ValidationException::withMessages(['category_public_id' => 'Choose an active category.']);
                }

                $publicId = (string) Str::ulid();
                $product = DB::table('products')->insertGetId([
                    ...Arr::except($data, ['variants', 'category_public_id']), 'public_id' => $publicId,
                    'product_category_id' => $category, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $units = DB::table('units')->whereIn('code', array_column($data['variants'], 'unit_code'))
                    ->where('is_active', true)->get(['code', 'id'])
                    ->mapWithKeys(fn (object $unit) => [strtolower($unit->code) => $unit->id]);
                $variants = [];
                foreach ($data['variants'] as $index => $variant) {
                    $unit = $units->get(strtolower($variant['unit_code']));
                    if ($unit === null) {
                        throw ValidationException::withMessages(["variants.{$index}.unit_code" => 'Choose an active unit.']);
                    }
                    $variants[] = [
                        ...Arr::except($variant, ['unit_code']), 'public_id' => (string) Str::ulid(),
                        'product_id' => $product, 'unit_id' => $unit, 'created_at' => now(), 'updated_at' => now(),
                    ];
                }
                DB::table('product_variants')->insert($variants);

                return $publicId;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['product' => 'The product slug or one of its SKUs already exists.']);
        }

        return ApiResponse::success(['public_id' => $publicId, 'status' => 'draft'], status: 201);
    }

    public function publish(string $product)
    {
        $updated = DB::table('products')->where('public_id', $product)->whereIn('status', ['draft', 'published'])
            ->update(['status' => 'published', 'updated_at' => now()]);
        abort_unless($updated || DB::table('products')->where('public_id', $product)->where('status', 'published')->exists(), 404);

        return ApiResponse::success(['public_id' => $product, 'status' => 'published']);
    }
}
