<?php

namespace App\Modules\Procurement\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class ProcurementPaymentService
{
    public function submit(
        int $organization,
        int $actor,
        string $payablePublicId,
        array $fields
    ): array {
        $data = Validator::make($fields, [
            'amount_minor' => [
                'required',
                'integer',
                'min:1',
                'max:1000000000000',
            ],
            'payment_channel' => [
                'required',
                'in:direct,platform',
            ],
            'request_key' => [
                'required',
                'string',
                'max:80',
                'regex:/\A[a-z0-9][a-z0-9_-]{0,79}\z/',
            ],
            'external_reference' => [
                'nullable',
                'required_if:payment_channel,direct',
                'string',
                'max:150',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:3000',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $organization,
            $actor,
            $payablePublicId,
            $data
        ) {
            $payable = DB::table('procurement_payables')
                ->where('organization_id', $organization)
                ->where('public_id', $payablePublicId)
                ->lockForUpdate()
                ->first();

            abort_unless($payable, 404);

            ProcurementFinancialStateGuard::assertScope($payable);

            $existing = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->where('request_key', $data['request_key'])
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if (
                    (int) $existing->amount_minor
                        !== (int) $data['amount_minor']
                    || $existing->payment_channel
                        !== $data['payment_channel']
                    || $existing->external_reference
                        !== ($data['external_reference'] ?? null)
                    || $existing->notes
                        !== ($data['notes'] ?? null)
                    || (int) $existing->submitted_by !== $actor
                ) {
                    $this->invalid(
                        'Request key was used with different payment details.'
                    );
                }

                return (array) $existing;
            }

            ProcurementFinancialStateGuard::assertBalance($payable);

            $pending = DB::table('procurement_payment_records')
                ->where('procurement_payable_id', $payable->id)
                ->where('status', 'pending_review')
                ->lockForUpdate()
                ->get(['amount_minor'])
                ->sum('amount_minor');

            if (!ProcurementFinancialRules::canSubmit(
                (int) $payable->accepted_amount_minor,
                (int) $payable->paid_amount_minor,
                (int) $pending,
                (int) $data['amount_minor']
            )) {
                $this->invalid(
                    'Payment exceeds available outstanding balance.'
                );
            }

            $id = DB::table('procurement_payment_records')
                ->insertGetId([
                    'public_id' => (string) Str::ulid(),
                    'procurement_payable_id' => $payable->id,
                    'submitted_by' => $actor,
                    'amount_minor' => $data['amount_minor'],
                    'payment_channel' => $data['payment_channel'],
                    'request_key' => $data['request_key'],
                    'external_reference' =>
                        $data['external_reference'] ?? null,
                    'notes' => $data['notes'] ?? null,
                    'status' => 'pending_review',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            return (array) DB::table('procurement_payment_records')
                ->where('id', $id)
                ->first();
        }, 3);
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages([
            'procurement_payment' => $message,
        ]);
    }
}