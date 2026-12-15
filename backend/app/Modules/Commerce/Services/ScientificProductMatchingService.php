<?php

namespace App\Modules\Commerce\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ScientificProductMatchingService
{
    public function verifiedLinks(): Builder
    {
        return DB::table('product_plant_links as link')
            ->join(
                'plant_species as species',
                'species.id',
                '=',
                'link.plant_species_id'
            )
            ->leftJoin(
                'plant_varieties as variety',
                'variety.id',
                '=',
                'link.plant_variety_id'
            )
            ->where('link.verification_status', 'verified')
            ->whereNotNull('link.verified_at')
            ->whereNotNull('link.verified_by')
            ->where('species.is_active', true)
            ->where('species.publication_status', 'published')
            ->where(function (Builder $query): void {
                $query
                    ->whereNull('link.plant_variety_id')
                    ->orWhereColumn(
                        'variety.plant_species_id',
                        'species.id'
                    );
            });
    }

    public function apply(
        Builder $products,
        ?string $speciesSlug,
        ?string $varietyPublicId = null
    ): Builder {
        if ($speciesSlug === null && $varietyPublicId === null) {
            return $products;
        }

        $links = $this->verifiedLinks()
            ->selectRaw('1')
            ->whereColumn('link.product_id', 'p.id');

        if ($speciesSlug !== null) {
            $links->where('species.slug', $speciesSlug);
        }

        if ($varietyPublicId !== null) {
            $links->where('variety.public_id', $varietyPublicId);
        }

        return $products->whereExists($links);
    }

    public function identity(int $productId): ?object
    {
        return $this->verifiedLinks()
            ->where('link.product_id', $productId)
            ->first([
                'species.public_id as species_public_id',
                'species.slug as species_slug',
                'species.scientific_name',
                'species.name_ar as species_name_ar',
                'species.name_en as species_name_en',
                'variety.public_id as variety_public_id',
                'variety.name_ar as variety_name_ar',
                'variety.name_en as variety_name_en',
                'link.verification_status',
            ]);
    }
}