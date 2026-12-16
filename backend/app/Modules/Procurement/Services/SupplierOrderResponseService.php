<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SupplierOrderResponseService
{
    public function respond(
        int $supplierId,
        int $actorId,
        string $publicId,
        array $data
    ): array {
        return DB::transaction(function () use (
            $supplierId,
            $actorId,
            $publicId,
            $data
        ) {
            $order = DB::table('purchase_orders')
                ->where('supplier_profile_id', $supplierId)
                ->where('public_id', $publicId)
                ->where('status', '!=', 'draft')
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            $latest = DB::table('supplier_order_responses')
                ->where('purchase_order_id', $order->id)
                ->orderByDesc('id')
                ->first();

            $target = $data['status'];
            $notes = trim($data['notes'] ?? '');
            $tracking = trim($data['tracking_reference'] ?? '');

            if ($latest
                && $latest->status === $target
                && ($latest->notes ?? '') === $notes
                && ($latest->tracking_reference ?? '') === $tracking
            ) {
                return $this->state(
                    $supplierId,
                    $publicId
                );
            }

            $hasReceipts = DB::table('goods_receipts')
                ->where('purchase_order_id', $order->id)
                ->exists();

            if (!ProcurementWorkflowRules::canRespond(
                $order->status,
                $latest?->status,
                $target,
                $hasReceipts
            )) {
                throw ValidationException::withMessages([
                    'status' => 'This response is not allowed.',
                ]);
            }

            if ($target === 'declined' && $notes === '') {
                throw ValidationException::withMessages([
                    'notes' => 'A decline reason is required.',
                ]);
            }

            if ($target !== 'dispatched' && $tracking !== '') {
                throw ValidationException::withMessages([
                    'tracking_reference' =>
                        'Tracking is allowed only for dispatch.',
                ]);
            }

            $managed = app(SupplierOrderMappingService::class)
                ->managed((int) $order->id);

            if ($managed) {
                $reservations = app(SupplierReservationService::class);

                if ($target === 'accepted') {
                    $reservations->reserve(
                        (int) $order->id,
                        $supplierId
                    );
                }

                if ($target === 'declined') {
                    $reservations->release(
                        (int) $order->id,
                        $supplierId
                    );
                }

                if ($target === 'dispatched') {
                    $reservations->dispatch(
                        (int) $order->id,
                        $supplierId,
                        $actorId
                    );
                }
            }

            DB::table('supplier_order_responses')->insert([
                'public_id' => (string) Str::ulid(),
                'purchase_order_id' => $order->id,
                'actor_user_id' => $actorId,
                'status' => $target,
                'notes' => $notes !== '' ? $notes : null,
                'tracking_reference' =>
                    $tracking !== '' ? $tracking : null,
                'created_at' => now(),
            ]);

            return $this->state(
                $supplierId,
                $publicId
            );
        }, 3);
    }

    public function state(
        int $supplierId,
        string $publicId
    ): array {
        $order = DB::table('purchase_orders')
            ->where('supplier_profile_id', $supplierId)
            ->where('public_id', $publicId)
            ->where('status', '!=', 'draft')
            ->first();

        abort_unless($order, 404);

        $history = DB::table('supplier_order_responses')
            ->where('purchase_order_id', $order->id)
            ->orderByDesc('id')
            ->get([
                'public_id',
                'status',
                'notes',
                'tracking_reference',
                'created_at',
            ]);

        $status = $history->first()?->status;

        return [
            'status' => $status,
            'order_status' => $order->status,
            'allowed_actions' =>
                SupplierOrderResponsePolicy::actions(
                    $order->status,
                    $status
                ),
            'history' => $history,
        ];
    }
}