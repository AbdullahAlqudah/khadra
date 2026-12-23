<?php

namespace App\Modules\Commerce\Http\Controllers;

use App\Modules\Commerce\Services\ScientificProductMatchingService;
use App\Shared\Http\Responses\ApiResponse;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CatalogController
{
    public function __construct(
        private readonly ScientificProductMatchingService $matching
    ) {}

    public function index(Request $request)
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', 'max:120'],
            'search' => ['nullable', 'string', 'max:120'],
            'species' => [
                'nullable',
                'string',
                'max:150',
                'regex:/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/',
            ],
            'variety' => ['nullable', 'ulid'],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
        ]);

        $query = $this->published()
            ->when(
                $filters['category'] ?? null,
                fn (Builder $query, string $slug) =>
                    $query->where('c.slug', $slug)
            )
            ->when(
                $filters['search'] ?? null,
                fn (Builder $query, string $search) =>
                    $query->where(
                        fn (Builder $names) =>
                            $names
                                ->where('p.name_ar', 'like', '%'.$search.'%')
                                ->orWhere('p.name_en', 'like', '%'.$search.'%')
                    )
            );

        $this->matching->apply(
            $query,
            $filters['species'] ?? null,
            $filters['variety'] ?? null
        );

        $products = $query
            ->addSelect('p.id')
            ->orderBy('p.name_en')
            ->orderBy('p.id')
            ->paginate(20);

        app(\App\Modules\Commerce\Services\CatalogImageService::class)->attach('product', $products->items());
        foreach ($products->items() as $item) { unset($item->id); }

        return ApiResponse::success(
            $products->items(),
            meta: [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'total' => $products->total(),
                'scientific_filter' => [
                    'species' => $filters['species'] ?? null,
                    'variety' => $filters['variety'] ?? null,
                    'verified_only' => true,
                ],
            ]
        );
    }

    public function show(string $slug)
    {
        $product = $this->published()
            ->addSelect(
                'p.id',
                'p.description_ar',
                'p.description_en'
            )
            ->where('p.slug', $slug)
            ->first();

        abort_unless($product, 404);

        $product->variants = $this->variants()
            ->where('v.product_id', $product->id)
            ->orderBy('v.sku')
            ->get([
                'v.public_id',
                'v.sku',
                'v.name_ar',
                'v.name_en',
                'u.code as unit_code',
                'u.symbol as unit_symbol',
            ]);

        $product->plant_identity = $this->matching->identity(
            (int) $product->id
        );

        app(\App\Modules\Commerce\Services\CatalogImageService::class)->attach('product', [$product], true);
        unset($product->id);

        return ApiResponse::success($product);
    }

    public function categories()
    {
        $categories = DB::table('product_categories')
            ->where('is_active', true)
            ->orderBy('name_en')
            ->orderBy('id')
            ->paginate(50, [
                'public_id',
                'slug',
                'name_ar',
                'name_en',
            ]);

        return ApiResponse::success(
            $categories->items(),
            meta: [
                'current_page' => $categories->currentPage(),
                'last_page' => $categories->lastPage(),
                'total' => $categories->total(),
            ]
        );
    }

    private function variants(): Builder
    {
        return DB::table('product_variants as v')
            ->join('units as u', 'u.id', '=', 'v.unit_id')
            ->where('v.is_active', true)
            ->where('u.is_active', true);
    }

    public function published(): Builder
    {
        return DB::table('products as p')
            ->join(
                'product_categories as c',
                'c.id',
                '=',
                'p.product_category_id'
            )
            ->where('p.status', 'published')
            ->where('c.is_active', true)
            ->whereExists(
                $this->variants()
                    ->selectRaw('1')
                    ->whereColumn('v.product_id', 'p.id')
            )
            ->select(
                'p.public_id',
                'p.slug',
                'p.name_ar',
                'p.name_en',
                'c.slug as category_slug'
            );
    }
}