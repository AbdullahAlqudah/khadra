<?php

namespace App\Modules\Procurement\Http\Controllers;

use App\Modules\Procurement\Services\ProcurementPayableService;
use App\Modules\Procurement\Services\ProcurementPaymentService;
use App\Modules\Procurement\Services\ProcurementPaymentReviewService;
use App\Modules\Procurement\Services\ProcurementFinancialReconciliation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class AdminProcurementFinanceController
{
    public function show(
        Request $request,
        string $organization,
        string $payable
    ): JsonResponse {
        $result = app(ProcurementPayableService::class)->show(
            $this->organizationId($organization),
            $payable
        );

        $reviewer = (int) $request->user()->id;
        $allowed = $request->user()->can('procurement.approve');

        foreach ($result['payments'] as $payment) {
            $payment->can_review = $allowed
                && $payment->status === 'pending_review'
                && (int) $payment->submitted_by !== $reviewer;

            $payment->can_confirm_external = $payment->can_review
                && $payment->payment_channel === 'direct'
                && trim((string) $payment->external_reference) !== '';
        }

        $currency = DB::table('currencies')
            ->where('id', $result['payable']->currency_id)
            ->first(['code', 'decimal_places']);

        return response()->json([
            'data' => [
                ...$result,
                'currency' => $currency,
                'financial_posting_enabled' => false,
            ],
        ]);
    }

    public function submit(
        Request $request,
        string $organization,
        string $payable
    ): JsonResponse {
        $result = app(ProcurementPaymentService::class)->submit(
            $this->organizationId($organization),
            (int) $request->user()->id,
            $payable,
            $request->all()
        );

        return response()->json([
            'data' => $result,
            'financial_posting_enabled' => false,
        ], 201);
    }

    public function reject(
        Request $request,
        string $organization,
        string $payable,
        string $payment
    ): JsonResponse {
        return response()->json([
            'data' => app(
                ProcurementPaymentReviewService::class
            )->reject(
                $this->organizationId($organization),
                (int) $request->user()->id,
                $payable,
                $payment,
                $request->all()
            ),
        ]);
    }

    public function confirmExternal(
        Request $request,
        string $organization,
        string $payable,
        string $payment
    ): JsonResponse {
        return response()->json([
            'data' => app(ProcurementPaymentReviewService::class)
                ->confirmExternal(
                    $this->organizationId($organization),
                    (int) $request->user()->id,
                    $payable,
                    $payment,
                    $request->all()
                ),
            'financial_posting_enabled' => false,
        ]);
    }

    public function reviewQueue(
        Request $request,
        string $organization
    ): JsonResponse {
        $organizationId = $this->organizationId($organization);

        $data = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1', 'max:100000'],
        ]);

        $queue = DB::table('procurement_payment_records as payment')
            ->join(
                'procurement_payables as payable',
                'payable.id',
                '=',
                'payment.procurement_payable_id'
            )
            ->join(
                'purchase_orders as orders',
                'orders.id',
                '=',
                'payable.purchase_order_id'
            )
            ->join('currencies as currency', 'currency.id', '=', 'payable.currency_id')
            ->where('payable.organization_id', $organizationId)
            ->where('orders.organization_id', $organizationId)
            ->where('payment.status', 'pending_review')
            ->orderBy('payment.id')
            ->paginate(20, [
                'payment.public_id',
                'payment.amount_minor',
                'payment.payment_channel',
                'payment.external_reference',
                'payment.submitted_by',
                'payment.created_at',
                'orders.public_id as order_public_id',
                'orders.reference as order_reference',
                'currency.code as currency',
                'currency.decimal_places',
            ], 'page', (int) ($data['page'] ?? 1));

        $actor = (int) $request->user()->id;

        foreach ($queue->getCollection() as $entry) {
            $entry->can_review = (int) $entry->submitted_by !== $actor;
            unset($entry->submitted_by);
        }

        return response()->json(['data' => $queue]);
    }

    public function synchronize(
        string $organization,
        string $purchaseOrder
    ): JsonResponse {
        return response()->json([
            'data' => app(
                ProcurementPayableService::class
            )->synchronize(
                $this->organizationId($organization),
                $purchaseOrder
            ),
        ]);
    }

    public function reconciliation(
        string $organization
    ): JsonResponse {
        return response()->json([
            'data' => app(
                ProcurementFinancialReconciliation::class
            )->audit(
                $this->organizationId($organization)
            ),
        ]);
    }

    private function organizationId(string $publicId): int
    {
        $organization = DB::table('organizations')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first(['id']);

        abort_unless($organization, 404);

        return (int) $organization->id;
    }
}