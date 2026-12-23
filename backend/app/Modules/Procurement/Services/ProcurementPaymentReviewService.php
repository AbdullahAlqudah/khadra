<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class ProcurementPaymentReviewService
{
    public function confirmExternal(
        int $organization,
        int $reviewer,
        string $payablePublicId,
        string $paymentPublicId,
        array $fields
    ): array {
        $data = Validator::make($fields, [
            'review_notes' => ['required', 'string', 'min:3', 'max:3000'],
            'evidence_verified' => ['required', 'accepted'],
        ])->validate();

        $notes = trim($data['review_notes']);

        if (mb_strlen($notes) < 3) {
            $this->invalidConfirmation('Review notes are required.');
        }

        return DB::transaction(function () use (
            $organization,
            $reviewer,
            $payablePublicId,
            $paymentPublicId,
            $notes
        ) {
            abort_unless(
                DB::table('organizations')
                    ->where('id', $organization)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->first(['id']),
                404
            );

            $payable = DB::table('procurement_payables')
                ->where('organization_id', $organization)
                ->where('public_id', $payablePublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($payable, 404);

            $payment = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->where('public_id', $paymentPublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($payment, 404);

            ProcurementFinancialStateGuard::assertScope($payable);

            $reference = trim((string) $payment->external_reference);

            if ($payment->payment_channel !== 'direct' || $reference === '') {
                $this->invalidConfirmation(
                    'Only verified external payments can be confirmed.'
                );
            }

            if (
                $payment->status === 'confirmed'
                && (int) $payment->reviewed_by === $reviewer
                && $payment->review_notes === $notes
            ) {
                return (array) $payment;
            }

            if (!ProcurementFinancialRules::canReview(
                $payment->status,
                (int) $payment->submitted_by,
                $reviewer
            )) {
                $this->invalidConfirmation(
                    'Independent payment review is required.'
                );
            }

            $records = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->whereIn('status', ['confirmed', 'pending_review'])
                ->lockForUpdate()
                ->get(['status', 'amount_minor']);

            $confirmed = (int) $records
                ->where('status', 'confirmed')
                ->sum('amount_minor');

            $pending = (int) $records
                ->where('status', 'pending_review')
                ->sum('amount_minor');

            $accepted = (int) $payable->accepted_amount_minor;
            $paid = (int) $payable->paid_amount_minor;
            $outstanding = (int) $payable->outstanding_amount_minor;
            $amount = (int) $payment->amount_minor;

            if (
                $accepted < 0
                || $paid < 0
                || $paid > $accepted
                || $outstanding !== $accepted - $paid
                || $confirmed !== $paid
                || $pending < 0
                || $pending > $outstanding
                || $amount <= 0
                || $amount > $pending
                || $amount > $outstanding
                || $payable->status !== ProcurementFinancialRules::status(
                    $accepted, $paid
                )
            ) {
                $this->invalidConfirmation(
                    'Payable requires reconciliation before confirmation.'
                );
            }

            $duplicate = DB::table('procurement_payment_records as record')
                ->join(
                    'procurement_payables as p',
                    'p.id',
                    '=',
                    'record.procurement_payable_id'
                )
                ->where('p.organization_id', $organization)
                ->where('record.status', 'confirmed')
                ->where('record.payment_channel', 'direct')
                ->where('record.id', '!=', $payment->id)
                ->whereRaw(
                    'LOWER(TRIM(record.external_reference)) = LOWER(?)',
                    [$reference]
                )
                ->lockForUpdate()
                ->first(['record.id']);

            if ($duplicate) {
                $this->invalidConfirmation(
                    'This external payment reference has already been confirmed.'
                );
            }

            $newPaid = $paid + $amount;

            DB::table('procurement_payment_records')
                ->where('id', $payment->id)
                ->update([
                    'status' => 'confirmed',
                    'reviewed_by' => $reviewer,
                    'review_notes' => $notes,
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('procurement_payables')
                ->where('id', $payable->id)
                ->update([
                    'paid_amount_minor' => $newPaid,
                    'outstanding_amount_minor' =>
                        ProcurementFinancialRules::outstanding(
                            $accepted, $newPaid
                        ),
                    'status' => ProcurementFinancialRules::status(
                        $accepted, $newPaid
                    ),
                    'updated_at' => now(),
                ]);

            // Records an externally completed payment only.
            // No wallet, payment gateway or live transfer is invoked.
            return (array) DB::table('procurement_payment_records')
                ->where('id', $payment->id)
                ->first();
        }, 3);
    }

    private function invalidConfirmation(string $message): never
    {
        throw ValidationException::withMessages([
            'payment' => $message,
        ]);
    }

    public function reject(
        int $organization,
        int $reviewer,
        string $payablePublicId,
        string $paymentPublicId,
        array $fields
    ): array {
        $data = Validator::make($fields, [
            'review_notes' => [
                'required',
                'string',
                'min:3',
                'max:3000',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $organization,
            $reviewer,
            $payablePublicId,
            $paymentPublicId,
            $data
        ) {
            $payable = DB::table('procurement_payables')
                ->where('organization_id', $organization)
                ->where('public_id', $payablePublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($payable, 404);

            $payment = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->where('public_id', $paymentPublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($payment, 404);

            if ($payment->status === 'rejected'
                && (int) $payment->reviewed_by === $reviewer
                && $payment->review_notes === $data['review_notes']) {
                return (array) $payment;
            }

            if (!ProcurementFinancialRules::canReview(
                $payment->status,
                (int) $payment->submitted_by,
                $reviewer
            )) {
                throw ValidationException::withMessages([
                    'payment' => 'Payment cannot be reviewed.',
                ]);
            }

            DB::table('procurement_payment_records')
                ->where('id', $payment->id)
                ->update([
                    'status' => 'rejected',
                    'reviewed_by' => $reviewer,
                    'review_notes' => $data['review_notes'],
                    'reviewed_at' => now(),
                    'updated_at' => now(),
                ]);

            return (array) DB::table('procurement_payment_records')
                ->where('id', $payment->id)
                ->first();
        }, 3);
    }
}