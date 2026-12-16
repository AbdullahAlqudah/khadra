<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProcurementPayableService
{
    public function synchronize(
        int $organization,
        string $orderPublicId
    ): array {
        return DB::transaction(function () use (
            $organization,
            $orderPublicId
        ) {
            $order = DB::table('purchase_orders')
                ->where('organization_id', $organization)
                ->where('public_id', $orderPublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            if (!in_array($order->status, [
                'partially_received',
                'received',
            ], true)) {
                $this->invalid(
                    'Only received goods can generate payables.'
                );
            }

            $currency = DB::table('currencies')
                ->where('id', $order->currency_id)
                ->first();

            abort_unless($currency, 422);

            $scale = (int) $currency->decimal_places;

            if ($scale < 0 || $scale > 6) {
                $this->invalid('Invalid currency precision.');
            }

            $factor = 10 ** $scale;

            $lines = DB::table('purchase_order_lines')
                ->where('purchase_order_id', $order->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $accepted = 0;

            foreach ($lines as $line) {
                $receipts = DB::table('goods_receipt_lines as grl')
                    ->join(
                        'goods_receipts as gr',
                        'gr.id',
                        '=',
                        'grl.goods_receipt_id'
                    )
                    ->where('gr.purchase_order_id', $order->id)
                    ->where('gr.organization_id', $organization)
                    ->where('gr.status', 'posted')
                    ->where('grl.purchase_order_line_id', $line->id)
                    ->lockForUpdate()
                    ->get(['grl.accepted_milli']);

                $acceptedMilli = (int) $receipts
                    ->sum('accepted_milli');

                $amount = DB::selectOne(
                    'SELECT CAST(
                        ROUND(
                            CAST(? AS DECIMAL(30,9)) * ?,
                            0
                        ) AS DECIMAL(30,0)
                    ) AS amount_minor',
                    [
                        (string) $line->line_total,
                        $factor,
                    ]
                );

                $raw = (string) $amount->amount_minor;

                if (!ctype_digit($raw)
                    || strlen($raw) > strlen((string) PHP_INT_MAX)
                    || (
                        strlen($raw) === strlen((string) PHP_INT_MAX)
                        && strcmp($raw, (string) PHP_INT_MAX) > 0
                    )) {
                    $this->invalid(
                        'Procurement line value exceeds supported limits.'
                    );
                }

                $allocated = ProcurementAllocationRules::allocate(
                    (int) $raw,
                    (int) $line->quantity_milli,
                    $acceptedMilli
                );

                if ($allocated > PHP_INT_MAX - $accepted) {
                    $this->invalid(
                        'Procurement payable exceeds supported limits.'
                    );
                }

                $accepted += $allocated;
            }

            $payable = DB::table('procurement_payables')
                ->where('purchase_order_id', $order->id)
                ->lockForUpdate()
                ->first();

            $paid = $payable
                ? (int) $payable->paid_amount_minor
                : 0;

            if ($paid > $accepted) {
                $this->invalid(
                    'Accepted valuation is below recorded payments.'
                );
            }

            $data = [
                'accepted_amount_minor' => $accepted,
                'paid_amount_minor' => $paid,
                'outstanding_amount_minor' =>
                    ProcurementFinancialRules::outstanding(
                        $accepted,
                        $paid
                    ),
                'status' => ProcurementFinancialRules::status(
                    $accepted,
                    $paid
                ),
                'updated_at' => now(),
            ];

            if ($payable) {
                DB::table('procurement_payables')
                    ->where('id', $payable->id)
                    ->update($data);
            } else {
                DB::table('procurement_payables')->insert([
                    ...$data,
                    'public_id' => (string) Str::ulid(),
                    'purchase_order_id' => $order->id,
                    'organization_id' => $organization,
                    'supplier_profile_id' => $order->supplier_profile_id,
                    'currency_id' => $order->currency_id,
                    'created_at' => now(),
                ]);
            }

            return (array) DB::table('procurement_payables')
                ->where('purchase_order_id', $order->id)
                ->first();
        }, 3);
    }

    public function show(
        int $organization,
        string $publicId
    ): array {
        $payable = DB::table('procurement_payables')
            ->where('organization_id', $organization)
            ->where('public_id', $publicId)
            ->first();

        abort_unless($payable, 404);

        return [
            'payable' => $payable,
            'payments' => DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->orderByDesc('id')
                ->get(),
        ];
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'procurement_finance' => $message,
        ]);
    }
}