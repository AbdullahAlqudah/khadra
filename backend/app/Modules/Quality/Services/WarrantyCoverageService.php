<?php

namespace App\Modules\Quality\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class WarrantyCoverageService
{
    public function retainedQuantity(int $lineId, int $ordered): int
    {
        $refunded = (int) DB::table('marketplace_returns')
            ->where('marketplace_order_line_id', $lineId)->where('status', 'refunded')->sum('quantity');
        return max(0, $ordered - $refunded);
    }

    public function options(string $order): array
    {
        $record = DB::table('marketplace_orders')->where('public_id', $order)->first(['id', 'status']);
        abort_unless($record, 404);
        if ($record->status !== 'paid') return [];
        return DB::table('marketplace_order_lines as l')
            ->join('seller_listings as listing', 'listing.id', '=', 'l.seller_listing_id')
            ->join('marketplace_shipments as s', function ($join) {
                $join->on('s.marketplace_order_id', '=', 'l.marketplace_order_id')
                    ->on('s.partner_activity_id', '=', 'listing.partner_activity_id');
            })
            ->where('l.marketplace_order_id', $record->id)->whereNotNull('s.delivered_at')
            ->whereNotExists(function (Builder $query) {
                $query->selectRaw('1')->from('product_warranties as w')
                    ->whereColumn('w.marketplace_order_line_id', 'l.id');
            })
            ->select('l.id as line_id', 'l.sku', 'l.name_ar', 'l.name_en', 'l.quantity', 's.delivered_at')
            ->selectRaw("(SELECT COALESCE(SUM(r.quantity),0) FROM marketplace_returns r WHERE r.marketplace_order_line_id = l.id AND r.status = 'refunded') as refunded_quantity")
            ->orderBy('l.id')->get()
            ->map(function ($row) {
                $row->retained_quantity = max(0, (int) $row->quantity - (int) $row->refunded_quantity);
                unset($row->refunded_quantity);
                return $row;
            })->filter(fn ($row) => $row->retained_quantity > 0)->values()->all();
    }

    public function audit(string $subject, int $id, int $actor, ?string $before, string $after): void
    {
        DB::table('audit_logs')->insert([
            'public_id' => (string) Str::ulid(),
            'actor_user_id' => $actor,
            'module' => 'warranty',
            'action' => $before === null ? 'created' : 'status_changed',
            'subject_type' => $subject,
            'subject_id' => $id,
            'old_values' => json_encode(['status' => $before], JSON_THROW_ON_ERROR),
            'new_values' => json_encode(['status' => $after], JSON_THROW_ON_ERROR),
            'created_at' => now(),
        ]);
    }

    public function history(string $claim, ?int $user): array
    {
        $record = DB::table('warranty_claims')->where('public_id', $claim)
            ->when($user !== null, fn ($query) => $query->where('user_id', $user))
            ->first(['id', 'status', 'created_at']);
        abort_unless($record, 404);
        $events = DB::table('audit_logs')->where('module', 'warranty')
            ->where('subject_type', 'warranty_claim')->where('subject_id', $record->id)
            ->orderBy('id')->get(['public_id', 'old_values', 'new_values', 'created_at'])
            ->map(function ($row) {
                return [
                    'public_id' => $row->public_id,
                    'from_status' => json_decode($row->old_values, true)['status'] ?? null,
                    'status' => json_decode($row->new_values, true)['status'] ?? null,
                    'occurred_at' => $row->created_at,
                ];
            })->all();
        return ['current_status' => $record->status, 'submitted_at' => $record->created_at, 'events' => $events];
    }
}
