<?php

namespace App\Modules\Procurement\Services;

use App\Modules\Partners\Models\SupplierProduct;
use App\Modules\Partners\Services\SupplierQuantityMath;
use App\Modules\Partners\Services\SupplierQuantityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class SupplierReservationService
{
    private const TABLE = 'supplier_order_reservations';

    public function reserve(
        int $orderId,
        int $supplierId
    ): void {
        DB::transaction(function () use ($orderId, $supplierId) {
            $order = $this->lockOrder($orderId, $supplierId);

            if ($order->status !== 'ordered') {
                $this->invalid('Only issued orders can reserve stock.');
            }

            $lines = DB::table('purchase_order_lines')
                ->where('purchase_order_id', $orderId)
                ->orderBy('product_variant_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lines->isEmpty()) {
                $this->invalid('Purchase order has no lines.');
            }

            foreach ($lines as $line) {
                $existing = DB::table(self::TABLE)
                    ->where('purchase_order_line_id', $line->id)
                    ->lockForUpdate()
                    ->first();

                if ($existing) {
                    if ($existing->status !== 'reserved'
                        || (int) $existing->quantity_milli !== (int) $line->quantity_milli) {
                        $this->invalid('Reservation state mismatch.');
                    }

                    continue;
                }

                $products = SupplierProduct::query()
                    ->where('supplier_profile_id', $supplierId)
                    ->whereKey($line->supplier_product_id)
                    ->where('product_variant_id', $line->product_variant_id)
                    ->where('status', 'active')
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get();

                if ($products->count() !== 1) {
                    $this->invalid(
                        'A unique active supplier product mapping is required.'
                    );
                }

                $product = $products->first();

                if (!ProcurementWorkflowRules::validMapping(
                    $supplierId,
                    (int) $product->supplier_profile_id,
                    (int) $line->product_variant_id,
                    (int) $product->product_variant_id,
                    (int) $order->currency_id,
                    (int) $product->currency_id,
                    (string) $line->supplier_unit,
                    (string) $product->unit
                )) {
                    $this->invalid('Supplier product mapping mismatch.');
                }

                $available = SupplierQuantityMath::scaled(
                    (string) $product->available_quantity
                );

                $reserved = $this->reservedQuantity($product->id);
                $quantity = (int) $line->quantity_milli;

                $minimum = SupplierQuantityMath::scaled(
                    (string) $product->minimum_order_quantity
                );

                if ($quantity < $minimum) {
                    $this->invalid('Quantity is below the supplier minimum.');
                }

                if (!SupplierReservationRules::canReserve(
                    $available,
                    $reserved,
                    $quantity
                )) {
                    $this->invalid('Insufficient unreserved supplier stock.');
                }

                DB::table(self::TABLE)->insert([
                    'public_id' => (string) Str::ulid(),
                    'purchase_order_line_id' => $line->id,
                    'supplier_product_id' => $product->id,
                    'quantity_milli' => $quantity,
                    'status' => 'reserved',
                    'reserved_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }, 3);
    }

    public function dispatch(
        int $orderId,
        int $supplierId,
        int $actorId
    ): void {
        DB::transaction(function () use (
            $orderId,
            $supplierId,
            $actorId
        ) {
            $order = $this->lockOrder($orderId, $supplierId);

            if ($order->status !== 'ordered') {
                $this->invalid('Order cannot be dispatched.');
            }

            $reservations = $this->reservations($orderId);

            $lineCount = DB::table('purchase_order_lines')
                ->where('purchase_order_id', $orderId)
                ->count();

            if ($lineCount === 0 || $reservations->count() !== $lineCount) {
                $this->invalid('Complete stock reservations are required.');
            }

            foreach ($reservations as $reservation) {
                $product = SupplierProduct::query()
                    ->where('supplier_profile_id', $supplierId)
                    ->whereKey($reservation->supplier_product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($reservation->status === 'dispatched') {
                    continue;
                }

                if (!SupplierReservationRules::canTransition(
                    $reservation->status,
                    'dispatched'
                )) {
                    $this->invalid('Invalid dispatch transition.');
                }

                $previous = (string) $product->available_quantity;
                $available = SupplierQuantityMath::scaled($previous);
                $reserved = $this->reservedQuantity($product->id);
                $quantity = (int) $reservation->quantity_milli;

                if (!SupplierReservationRules::canDispatch(
                    $available,
                    $reserved,
                    $quantity
                )) {
                    $this->invalid('Insufficient reserved supplier stock.');
                }

                $product->available_quantity =
                    SupplierQuantityMath::format($available - $quantity);

                $product->save();

                app(SupplierQuantityService::class)->record(
                    $product,
                    $previous,
                    $actorId
                );

                DB::table(self::TABLE)
                    ->where('id', $reservation->id)
                    ->update([
                        'status' => 'dispatched',
                        'dispatched_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        }, 3);
    }

    public function release(
        int $orderId,
        int $supplierId
    ): void {
        DB::transaction(function () use ($orderId, $supplierId) {
            $order = $this->lockOrder($orderId, $supplierId);

            if (!in_array($order->status, ['draft', 'ordered', 'cancelled'], true)) {
                $this->invalid('Order reservations cannot be released.');
            }

            foreach ($this->reservations($orderId) as $reservation) {
                SupplierProduct::query()
                    ->where('supplier_profile_id', $supplierId)
                    ->whereKey($reservation->supplier_product_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($reservation->status === 'released') {
                    continue;
                }

                if (!SupplierReservationRules::canTransition(
                    $reservation->status,
                    'released'
                )) {
                    $this->invalid('Dispatched stock cannot be released.');
                }

                DB::table(self::TABLE)
                    ->where('id', $reservation->id)
                    ->update([
                        'status' => 'released',
                        'released_at' => now(),
                        'updated_at' => now(),
                    ]);
            }
        }, 3);
    }

    private function lockOrder(
        int $orderId,
        int $supplierId
    ): object {
        $order = DB::table('purchase_orders')
            ->where('id', $orderId)
            ->where('supplier_profile_id', $supplierId)
            ->lockForUpdate()
            ->first();

        abort_unless($order, 404);

        DB::table('supplier_profiles')
            ->where('id', $supplierId)
            ->lockForUpdate()
            ->first();

        return $order;
    }

    private function reservations(int $orderId)
    {
        return DB::table(self::TABLE.' as r')
            ->join(
                'purchase_order_lines as l',
                'l.id',
                '=',
                'r.purchase_order_line_id'
            )
            ->where('l.purchase_order_id', $orderId)
            ->orderBy('r.supplier_product_id')
            ->orderBy('r.id')
            ->lockForUpdate()
            ->get(['r.*']);
    }

    private function reservedQuantity(int $productId): int
    {
        return (int) DB::table(self::TABLE)
            ->where('supplier_product_id', $productId)
            ->where('status', 'reserved')
            ->lockForUpdate()
            ->get(['quantity_milli'])
            ->sum('quantity_milli');
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'supplier_stock' => $message,
        ]);
    }
}