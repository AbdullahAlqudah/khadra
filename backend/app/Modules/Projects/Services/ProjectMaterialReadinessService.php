<?php

namespace App\Modules\Projects\Services;

use App\Modules\Inventory\Services\EligibleStockService;
use Illuminate\Support\Facades\DB;

final class ProjectMaterialReadinessService
{
    public function inspect(string $projectId, int $page)
    {
        $project = DB::table('agricultural_projects')
            ->where('public_id', $projectId)
            ->first();

        abort_unless($project, 404);

        return DB::table('project_materials')
            ->where('project_id', $project->id)
            ->orderBy('id')
            ->paginate(20, ['*'], 'page', $page)
            ->through(function ($material) use ($project) {
                $item = DB::table('inventory_items as i')
                    ->join(
                        'product_variants as v',
                        'v.id', '=', 'i.product_variant_id'
                    )
                    ->join('units as u', 'u.id', '=', 'v.unit_id')
                    ->where('i.id', $material->inventory_item_id)
                    ->where('i.organization_id', $project->organization_id)
                    ->where('i.is_active', true)
                    ->where('v.is_active', true)
                    ->first([
                        'i.id',
                        'v.sku',
                        'v.name_ar',
                        'v.name_en',
                        'u.symbol as unit',
                    ]);

                $required = (int) $material->required_milli;

                if (!$item) {
                    return [
                        'public_id' => $material->public_id,
                        'required_milli' => $required,
                        'eligible_milli' => null,
                        'shortage_milli' => null,
                        'status' => 'unavailable',
                    ];
                }

                $balances = DB::table('stock_balances as balance')
                    ->join(
                        'warehouses as warehouse',
                        'warehouse.id', '=', 'balance.warehouse_id'
                    )
                    ->where('balance.organization_id', $project->organization_id)
                    ->where('warehouse.organization_id', $project->organization_id)
                    ->where('warehouse.is_active', true)
                    ->where('balance.inventory_item_id', $item->id)
                    ->pluck('balance.id');

                $eligible = 0;
                $consistent = true;

                foreach ($balances as $balanceId) {
                    $stock = app(EligibleStockService::class)
                        ->inspect(
                            (int) $project->organization_id,
                            (int) $balanceId
                        );

                    $consistent = $consistent && $stock['consistent'];
                    $eligible += (int) $stock['eligible_milli'];
                }

                return [
                    'public_id' => $material->public_id,
                    'item' => $item,
                    'required_milli' => $required,
                    'eligible_milli' => $consistent ? $eligible : null,
                    'shortage_milli' => $consistent
                        ? max(0, $required - $eligible)
                        : null,
                    'status' => !$consistent
                        ? 'inventory_inconsistent'
                        : ($eligible >= $required ? 'available' : 'shortage'),
                ];
            });
    }
}