<?php

namespace App\Modules\Finance\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MarketplaceInvoiceService
{
    public function issue(string $orderPublicId, int $actor): object
    {
        return DB::transaction(function () use ($orderPublicId, $actor) {
            $order = DB::table('marketplace_orders')
                ->where('public_id', $orderPublicId)
                ->lockForUpdate()->first();

            abort_unless($order, 404);

            $existing = DB::table('marketplace_invoices')
                ->where('marketplace_order_id', $order->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            if ($order->status !== 'paid') {
                $this->reject('Only paid orders can be invoiced.');
            }

            $captures = DB::table('marketplace_payment_attempts')
                ->where('marketplace_order_id', $order->id)
                ->where('status', 'captured')
                ->lockForUpdate()->get();

            if ($captures->count() !== 1) {
                $this->reject('Exactly one captured payment is required.');
            }

            $payment = $captures->first();

            if ($payment->provider !== 'sandbox' || !$payment->captured_at) {
                $this->reject('Only confirmed sandbox captures are supported.');
            }

            $currency = DB::table('currencies')
                ->where('id', $order->currency_id)->first();

            $customer = DB::table('customers')
                ->where('id', $order->customer_id)->first();

            if (
                !$currency || !$customer ||
                $payment->currency !== $currency->code ||
                (int) $payment->amount_minor !== (int) $order->total_minor
            ) {
                $this->reject('Payment or customer information is inconsistent.');
            }

            $lines = DB::table('marketplace_order_lines')
                ->where('marketplace_order_id', $order->id)
                ->orderBy('id')->get();

            if ($lines->isEmpty()) {
                $this->reject('The order has no invoice lines.');
            }

            $total = 0;

            foreach ($lines as $line) {
                $total = InvoiceAmounts::add(
                    $total,
                    InvoiceAmounts::lineTotal(
                        (int) $line->unit_price_minor,
                        (int) $line->quantity
                    )
                );
            }

            if ($total !== (int) $order->total_minor) {
                $this->reject('Invoice lines do not match the captured amount.');
            }

            $publicId = (string) Str::ulid();

            $id = DB::table('marketplace_invoices')->insertGetId([
                'public_id' => $publicId,
                'document_number' => 'INV-' . $publicId,
                'marketplace_order_id' => $order->id,
                'payment_attempt_id' => $payment->id,
                'customer_id' => $customer->id,
                'issued_by' => $actor,
                'customer_number' => $customer->customer_number,
                'order_public_id' => $order->public_id,
                'provider' => $payment->provider,
                'currency' => $currency->code,
                'currency_decimals' => $currency->decimal_places,
                'total_minor' => $total,
                'paid_at' => $payment->captured_at,
                'issued_at' => now()->utc(),
            ]);

            foreach ($lines as $line) {
                DB::table('marketplace_invoice_lines')->insert([
                    'marketplace_invoice_id' => $id,
                    'marketplace_order_line_id' => $line->id,
                    'sku' => $line->sku,
                    'name_ar' => $line->name_ar,
                    'name_en' => $line->name_en,
                    'quantity' => $line->quantity,
                    'unit_price_minor' => $line->unit_price_minor,
                    'total_minor' => InvoiceAmounts::lineTotal(
                        (int) $line->unit_price_minor,
                        (int) $line->quantity
                    ),
                ]);
            }

            return DB::table('marketplace_invoices')
                ->where('id', $id)->first();
        }, 3);
    }

    public function issueCredit(string $returnPublicId, int $actor): object
    {
        return DB::transaction(function () use ($returnPublicId, $actor) {
            $reference = DB::table('marketplace_returns as r')
                ->join('marketplace_order_lines as l',
                    'l.id', '=', 'r.marketplace_order_line_id')
                ->where('r.public_id', $returnPublicId)
                ->first(['r.id', 'l.marketplace_order_id']);

            abort_unless($reference, 404);

            $order = DB::table('marketplace_orders')
                ->where('id', $reference->marketplace_order_id)
                ->lockForUpdate()->first();

            abort_unless($order, 404);

            $return = DB::table('marketplace_returns')
                ->where('id', $reference->id)
                ->lockForUpdate()->first();

            $existing = DB::table('marketplace_credit_notes')
                ->where('marketplace_return_id', $return->id)->first();

            if ($existing) {
                return $existing;
            }

            if ($return->status !== 'refunded' || !$return->decided_at) {
                $this->reject('The return has not been refunded.');
            }

            $invoice = $this->issue($order->public_id, $actor);

            $line = DB::table('marketplace_invoice_lines')
                ->where('marketplace_invoice_id', $invoice->id)
                ->where('marketplace_order_line_id',
                    $return->marketplace_order_line_id)
                ->first();

            if (
                !$line ||
                $return->currency !== $invoice->currency ||
                (int) $return->payment_attempt_id !==
                    (int) $invoice->payment_attempt_id
            ) {
                $this->reject('Refund does not match the invoice.');
            }

            $amount = InvoiceAmounts::lineTotal(
                (int) $line->unit_price_minor,
                (int) $return->quantity
            );

            if ($amount !== (int) $return->refund_minor) {
                $this->reject('Refund amount is inconsistent.');
            }

            $previousQuantity = (int) DB::table('marketplace_credit_notes')
                ->where('marketplace_invoice_line_id', $line->id)
                ->sum('quantity');

            $previousAmount = (int) DB::table('marketplace_credit_notes')
                ->where('marketplace_invoice_id', $invoice->id)
                ->sum('amount_minor');

            if (
                $previousQuantity + (int) $return->quantity >
                    (int) $line->quantity ||
                $amount > InvoiceAmounts::remaining(
                    (int) $invoice->total_minor,
                    $previousAmount
                )
            ) {
                $this->reject('Credit exceeds the original invoice.');
            }

            $publicId = (string) Str::ulid();

            $id = DB::table('marketplace_credit_notes')->insertGetId([
                'public_id' => $publicId,
                'document_number' => 'CN-' . $publicId,
                'marketplace_invoice_id' => $invoice->id,
                'marketplace_return_id' => $return->id,
                'marketplace_invoice_line_id' => $line->id,
                'issued_by' => $actor,
                'quantity' => $return->quantity,
                'amount_minor' => $amount,
                'currency' => $invoice->currency,
                'refunded_at' => $return->decided_at,
                'issued_at' => now()->utc(),
            ]);

            return DB::table('marketplace_credit_notes')
                ->where('id', $id)->first();
        }, 3);
    }

    private function documents(?int $user = null)
    {
        return DB::table('marketplace_invoices as i')
            ->join('customers as c', 'c.id', '=', 'i.customer_id')
            ->when($user !== null, function ($q) use ($user) {
                $q->where('c.user_id', $user)
                    ->whereNull('c.organization_id');
            });
    }

    public function index(?int $user = null)
    {
        return $this->documents($user)
            ->orderByDesc('i.id')
            ->paginate(25, [
                'i.public_id',
                'i.document_number',
                'i.order_public_id',
                'i.customer_number',
                'i.currency',
                'i.currency_decimals',
                'i.total_minor',
                'i.provider',
                'i.issued_at',
            ]);
    }

    public function show(string $publicId, ?int $user = null): array
    {
        $invoice = $this->documents($user)
            ->where('i.public_id', $publicId)
            ->first(['i.*']);

        abort_unless($invoice, 404);

        $lines = DB::table('marketplace_invoice_lines')
            ->where('marketplace_invoice_id', $invoice->id)
            ->get([
                'id', 'sku', 'name_ar', 'name_en',
                'quantity', 'unit_price_minor', 'total_minor',
            ]);

        $credits = DB::table('marketplace_credit_notes')
            ->where('marketplace_invoice_id', $invoice->id)
            ->get([
                'public_id', 'document_number',
                'marketplace_invoice_line_id',
                'quantity', 'amount_minor',
                'currency', 'refunded_at', 'issued_at',
            ]);

        $credited = 0;

        foreach ($credits as $credit) {
            $credited = InvoiceAmounts::add(
                $credited, (int) $credit->amount_minor
            );
        }

        return [
            'invoice' => [
                'public_id' => $invoice->public_id,
                'document_number' => $invoice->document_number,
                'order_public_id' => $invoice->order_public_id,
                'customer_number' => $invoice->customer_number,
                'currency' => $invoice->currency,
                'currency_decimals' => $invoice->currency_decimals,
                'total_minor' => (string) $invoice->total_minor,
                'provider' => $invoice->provider,
                'paid_at' => $invoice->paid_at,
                'issued_at' => $invoice->issued_at,
            ],
            'lines' => $lines->map(function ($line) {
                $line->unit_price_minor = (string) $line->unit_price_minor;
                $line->total_minor = (string) $line->total_minor;

                return $line;
            }),
            'credit_notes' => $credits->map(function ($credit) {
                $credit->amount_minor = (string) $credit->amount_minor;

                return $credit;
            }),
            'credited_minor' => (string) $credited,
            'net_documented_minor' => (string) InvoiceAmounts::remaining(
                (int) $invoice->total_minor,
                $credited
            ),
            'notice' => 'Internal sandbox document. Not a tax invoice.',
        ];
    }

    public function eligibleOrders()
    {
        return DB::table('marketplace_orders as o')
            ->join('marketplace_payment_attempts as p',
                'p.marketplace_order_id', '=', 'o.id')
            ->leftJoin('marketplace_invoices as i',
                'i.marketplace_order_id', '=', 'o.id')
            ->where('o.status', 'paid')
            ->where('p.status', 'captured')
            ->where('p.provider', 'sandbox')
            ->whereNull('i.id')
            ->orderByDesc('o.id')
            ->paginate(25, [
                'o.public_id',
                'p.currency',
                'p.amount_minor',
                'p.captured_at',
            ]);
    }

    public function eligibleReturns()
    {
        return DB::table('marketplace_returns as r')
            ->leftJoin('marketplace_credit_notes as c',
                'c.marketplace_return_id', '=', 'r.id')
            ->where('r.status', 'refunded')
            ->whereNull('c.id')
            ->orderByDesc('r.id')
            ->paginate(25, [
                'r.public_id',
                'r.currency',
                'r.refund_minor',
                'r.decided_at',
            ]);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'invoice' => $message,
        ]);
    }
}