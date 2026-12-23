<?php

namespace App\Modules\Quality\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class WarrantyService
{
    private function ownedLines(int $user)
    {
        return DB::table('marketplace_order_lines as l')
            ->join('marketplace_orders as o', 'o.id', '=', 'l.marketplace_order_id')
            ->join('customers as c', 'c.id', '=', 'o.customer_id')
            ->where('c.user_id', $user)
            ->whereNull('c.organization_id');
    }

    public function mine(int $user)
    {
        return $this->ownedLines($user)
            ->join('product_warranties as w', 'w.marketplace_order_line_id', '=', 'l.id')
            ->select(['w.public_id', 'w.terms', 'w.starts_on', 'w.ends_on', 'w.status', 'l.name_ar', 'l.name_en', 'o.public_id as order_public_id'])
            ->selectRaw("CASE WHEN o.status = 'paid' AND w.status = 'active' AND w.starts_on <= ? AND w.ends_on >= ?
                AND l.quantity > (SELECT COALESCE(SUM(r.quantity),0) FROM marketplace_returns r WHERE r.marketplace_order_line_id = l.id AND r.status = 'refunded')
                AND NOT EXISTS (SELECT 1 FROM warranty_claims wc WHERE wc.product_warranty_id = w.id AND wc.status IN ('submitted','under_review','approved'))
                THEN 1 ELSE 0 END AS claim_available", [today()->toDateString(), today()->toDateString()])
            ->orderByDesc('w.id')->paginate(25);
    }

    public function issue(int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'marketplace_order_line_id' => 'required|integer',
            'terms' => 'required|string|max:10000',
            'starts_on' => 'required|date_format:Y-m-d',
            'ends_on' => 'required|date_format:Y-m-d|after_or_equal:starts_on',
        ])->validate();

        return DB::transaction(function () use ($actor, $data) {
            $line = DB::table('marketplace_order_lines')
                ->where('id', $data['marketplace_order_line_id'])
                ->first();

            abort_unless($line, 404);

            $order = DB::table('marketplace_orders')
                ->where('id', $line->marketplace_order_id)
                ->lockForUpdate()->first();

            abort_unless($order && $order->status === 'paid', 422);

            $delivered = DB::table('marketplace_shipments as s')
                ->join('seller_listings as l', 'l.partner_activity_id', '=', 's.partner_activity_id')
                ->where('s.marketplace_order_id', $order->id)
                ->where('l.id', $line->seller_listing_id)
                ->whereNotNull('s.delivered_at')
                ->exists();

            abort_unless($delivered, 422, 'Delivery is required.');
            abort_unless(app(WarrantyCoverageService::class)->retainedQuantity((int) $line->id, (int) $line->quantity) > 0,
                422, 'A fully refunded item cannot receive a new warranty.');

            abort_if(
                DB::table('product_warranties')
                    ->where('marketplace_order_line_id', $line->id)
                    ->exists(),
                422,
                'Warranty already issued.'
            );

            $id = DB::table('product_warranties')->insertGetId([
                ...$data,
                'public_id' => (string) Str::ulid(),
                'issued_by' => $actor,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $warranty = DB::table('product_warranties')->find($id);
            app(WarrantyCoverageService::class)->audit('product_warranty', $id, $actor, null, $warranty->status);
            return $warranty;
        }, 3);
    }

    public function claim(int $user, array $input): object
    {
        $data = Validator::make($input, [
            'warranty' => 'required|ulid',
            'description' => 'required|string|max:5000',
            'request_key' => 'required|uuid',
        ])->validate();

        return DB::transaction(function () use ($user, $data) {
            DB::table('users')->where('id', $user)
                ->lockForUpdate()->first();

            $warranty = $this->ownedLines($user)
                ->join('product_warranties as w', 'w.marketplace_order_line_id', '=', 'l.id')
                ->where('w.public_id', $data['warranty'])
                ->select('w.*', 'o.status as order_status', 'l.quantity as ordered_quantity')
                ->lockForUpdate()->first();

            abort_unless($warranty, 404);

            $existing = DB::table('warranty_claims')
                ->where('user_id', $user)
                ->where('request_key', $data['request_key'])->first();

            if ($existing) {
                abort_unless(
                    (int) $existing->product_warranty_id === (int) $warranty->id &&
                    $existing->description === $data['description'],
                    422,
                    'Request key conflict.'
                );

                return $existing;
            }

            abort_unless($warranty->order_status === 'paid' && app(WarrantyCoverageService::class)
                ->retainedQuantity((int) $warranty->marketplace_order_line_id, (int) $warranty->ordered_quantity) > 0,
                422, 'The order line no longer has eligible retained items.');

            $today = today()->toDateString();

            abort_unless(
                $warranty->status === 'active' &&
                $warranty->starts_on <= $today &&
                $warranty->ends_on >= $today,
                422,
                'Warranty is not currently valid.'
            );

            abort_if(
                DB::table('warranty_claims')
                    ->where('product_warranty_id', $warranty->id)
                    ->whereIn('status', ['submitted', 'under_review', 'approved'])
                    ->exists(),
                422,
                'An unresolved claim already exists.'
            );

            $id = DB::table('warranty_claims')->insertGetId([
                'public_id' => (string) Str::ulid(),
                'product_warranty_id' => $warranty->id,
                'user_id' => $user,
                'description' => $data['description'],
                'request_key' => $data['request_key'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $claim = DB::table('warranty_claims')->find($id);
            app(WarrantyCoverageService::class)->audit('warranty_claim', $id, $user, null, $claim->status);
            return $claim;
        }, 3);
    }

    public function decide(string $publicId, int $actor, array $input): object
    {
        $data = Validator::make($input, [
            'status' => 'required|in:under_review,approved,rejected,resolved',
            'notes' => 'required|string|max:5000',
            'expected_status' => 'nullable|in:submitted,under_review,approved,rejected,resolved',
        ])->validate();

        return DB::transaction(function () use ($publicId, $actor, $data) {
            $record = DB::table('warranty_claims')
                ->where('public_id', $publicId)
                ->lockForUpdate()->first();

            abort_unless($record, 404);
            abort_if((int) $record->user_id === $actor, 422, 'A claim requires an independent reviewer.');
            if ($record->status === $data['status'] && (int) $record->decided_by === $actor
                && $record->decision_note === $data['notes']) {
                return $record;
            }
            if (isset($data['expected_status'])) {
                abort_unless($record->status === $data['expected_status'], 409, 'Claim status changed. Refresh before saving.');
            }

            abort_unless(
                WorkflowRules::allows('claims', $record->status, $data['status']),
                422,
                'Invalid claim transition.'
            );

            DB::table('warranty_claims')->where('id', $record->id)->update([
                'status' => $data['status'],
                'decided_by' => $actor,
                'decision_note' => $data['notes'],
                'decided_at' => now(),
                'updated_at' => now(),
            ]);

            app(WarrantyCoverageService::class)->audit('warranty_claim', (int) $record->id, $actor, $record->status, $data['status']);
            return DB::table('warranty_claims')->find($record->id);
        }, 3);
    }
}