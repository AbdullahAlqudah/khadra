<?php

namespace App\Modules\Partners\Http\Controllers;

use App\Modules\Nursery\Services\NurseryProductionService;
use App\Modules\Services\Services\AgriculturalServiceManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PartnerOperationsController
{
    public static function allows(array $workspace, string $activity): bool
    {
        return ($workspace['type'] ?? null) === 'partner'
            && ($workspace['operational'] ?? false) === true
            && ($workspace['owner_type'] ?? null) === 'organization'
            && in_array($workspace['membership_role'] ?? null, ['owner', 'manager'], true)
            && filled($workspace['organization_public_id'] ?? null)
            && collect($workspace['activities'] ?? [])->contains(fn ($item) =>
                ($item['code'] ?? null) === $activity && ($item['operational'] ?? false) === true);
    }

    private function organization(Request $request, string $activity): int
    {
        $workspace = $request->attributes->get('workspace');
        abort_unless(self::allows($workspace, $activity), 403);
        $id = DB::table('organizations as o')->join('organization_members as m', 'm.organization_id', '=', 'o.id')
            ->where('o.public_id', $workspace['organization_public_id'])
            ->where('o.status', 'active')->where('o.verification_status', 'verified')->whereNull('o.deleted_at')
            ->where('m.user_id', $request->user()->id)->where('m.status', 'active')->whereNull('m.left_at')
            ->whereIn('m.membership_role', ['owner', 'manager'])->value('o.id');
        abort_unless($id, 403);
        return (int) $id;
    }

    public function nursery(Request $request)
    {
        $org = $this->organization($request, 'nursery');
        return response()->json(['data' => [
            'batches' => DB::table('nursery_production_batches as b')->join('plant_species as p', 'p.id', '=', 'b.plant_species_id')
                ->where('b.organization_id', $org)->latest('b.id')->limit(50)
                ->get(['b.public_id', 'b.reference', 'b.stage', 'b.status', 'b.initial_quantity', 'b.lost_quantity', 'b.expected_ready_on', 'p.name_ar', 'p.name_en']),
            'species' => DB::table('plant_species')->where('is_active', true)->where('publication_status', 'published')
                ->orderBy('name_en')->get(['public_id', 'name_ar', 'name_en']),
            'stock' => DB::table('stock_balances as s')
                ->join('warehouses as w', 'w.id', '=', 's.warehouse_id')
                ->join('inventory_items as i', 'i.id', '=', 's.inventory_item_id')
                ->join('product_variants as v', 'v.id', '=', 'i.product_variant_id')
                ->where('s.organization_id', $org)->where('w.organization_id', $org)->where('i.organization_id', $org)
                ->orderBy('v.sku')->limit(100)->get(['v.sku', 'v.name_ar', 'v.name_en', 'w.name_ar as warehouse_ar', 'w.name_en as warehouse_en', 's.on_hand_milli', 's.reserved_milli']),
        ]]);
    }

    public function createBatch(Request $request, NurseryProductionService $nursery)
    {
        $org = $this->organization($request, 'nursery');
        $input = $request->validate(['plant' => ['required', 'ulid']]);
        $species = DB::table('plant_species')->where('public_id', $input['plant'])
            ->where('is_active', true)->where('publication_status', 'published')->value('id');
        abort_unless($species, 422, 'Published plant required.');
        $batch = $nursery->create($request->user()->id, [
            ...$request->only(['reference', 'propagation_method', 'initial_quantity', 'started_on', 'expected_ready_on', 'notes']),
            'organization_id' => $org, 'plant_species_id' => $species,
        ]);
        return response()->json(['data' => ['public_id' => $batch->public_id]], 201);
    }

    public function batchEvent(Request $request, string $batch, NurseryProductionService $nursery)
    {
        return DB::transaction(function () use ($request, $batch, $nursery) {
            $org = $this->organization($request, 'nursery');
            abort_unless(DB::table('nursery_production_batches')->where('organization_id', $org)
                ->where('public_id', $batch)->lockForUpdate()->first(), 404);
            $event = $nursery->event($request->user()->id, $batch,
                $request->only(['request_key', 'event_type', 'quantity', 'stage', 'notes']));
            return response()->json(['data' => ['public_id' => $event->public_id]]);
        }, 3);
    }

    private function requests(int $org)
    {
        return DB::table('agricultural_service_requests as r')
            ->join('agricultural_services as s', 's.id', '=', 'r.agricultural_service_id')
            ->where('s.organization_id', $org);
    }

    public function services(Request $request)
    {
        $org = $this->organization($request, 'service_provider');
        return response()->json(['data' => [
            'requests' => $this->requests($org)->orderByDesc('r.id')->limit(50)
                ->get(['r.public_id', 'r.description', 'r.region', 'r.preferred_date', 'r.status', 's.name_ar', 's.name_en']),
            'appointments' => DB::table('agricultural_service_appointments as a')
                ->join('agricultural_service_requests as r', 'r.id', '=', 'a.agricultural_service_request_id')
                ->join('agricultural_services as s', 's.id', '=', 'r.agricultural_service_id')
                ->where('s.organization_id', $org)->orderByDesc('a.starts_at')->limit(50)
                ->get(['a.public_id', 'a.starts_at', 'a.ends_at', 'a.consultation_mode', 'a.status', 's.name_ar', 's.name_en']),
            'currencies' => DB::table('currencies')->where('is_active', true)->orderBy('code')->pluck('code'),
        ]]);
    }

    public function quote(Request $request, string $record, AgriculturalServiceManager $manager)
    {
        return DB::transaction(function () use ($request, $record, $manager) {
            $org = $this->organization($request, 'service_provider');
            $owned = $this->requests($org)->where('r.public_id', $record)
                ->lockForUpdate()->first(['r.id', 'r.status', 'r.user_id']);
            abort_unless($owned, 404);
            abort_if((int) $owned->user_id === (int) $request->user()->id, 403, 'Cannot quote your own request.');
            // An initial offer only. Revisions retain the existing controlled admin flow.
            abort_unless($owned->status === 'requested', 409, 'Request is no longer awaiting an initial quote.');
            $quote = $manager->quote($request->user()->id, $record,
                $request->only(['amount', 'currency_code', 'scope', 'valid_until']));
            return response()->json(['data' => ['public_id' => $quote->public_id]], 201);
        }, 3);
    }
}
