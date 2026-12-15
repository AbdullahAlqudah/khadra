<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class TransferReviewService
{
    public function review(
        int $actorId,
        string $publicId,
        array $input
    ): object {
        $data = Validator::make($input, [
            'action' => [
                'required',
                'in:under_review,rejected,statement_matched',
            ],
            'notes' => [
                'required',
                'string',
                'max:1000',
            ],
            'statement_reference' => [
                'required_if:action,statement_matched',
                'nullable',
                'string',
                'max:191',
            ],
            'reference' => [
                'required_if:action,statement_matched',
                'nullable',
                'string',
                'max:100',
            ],
            'receiving_account_id' => [
                'required_if:action,statement_matched',
                'nullable',
                'string',
                'max:100',
            ],
            'provider' => [
                'required_if:action,statement_matched',
                'nullable',
                'in:cliq,orange_money,bank_transfer',
            ],
            'amount_minor' => [
                'required_if:action,statement_matched',
                'nullable',
                'integer',
                'min:1',
                'max:1000000000000',
            ],
            'currency' => [
                'required_if:action,statement_matched',
                'nullable',
                'regex:/^[A-Z]{3}$/D',
            ],
            'direction' => [
                'required_if:action,statement_matched',
                'nullable',
                'in:credit',
            ],
            'statement_status' => [
                'required_if:action,statement_matched',
                'nullable',
                'in:booked',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $actorId,
            $publicId,
            $data
        ) {
            $reference = DB::table('payment_transfer_records')
                ->where('public_id', $publicId)
                ->first();

            abort_unless($reference, 404);

            $order = DB::table('marketplace_orders')
                ->where('id', $reference->marketplace_order_id)
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            $record = DB::table('payment_transfer_records')
                ->where('id', $reference->id)
                ->lockForUpdate()
                ->first();

            abort_unless($record, 404);

            if ((int) $record->user_id === $actorId) {
                $this->reject(
                    'Reviewing your own transfer is prohibited.'
                );
            }

            $next = $data['action'];

            if ($record->status === $next) {
                return $record;
            }

            if (!(new TransferLifecycle())->allows(
                $record->status,
                $next
            )) {
                $this->reject(
                    'Invalid transfer status transition.'
                );
            }

            $changes = [
                'status' => $next,
                'reviewed_by' => $actorId,
                'review_notes' => $data['notes'],
                'reviewed_at' => now(),
                'updated_at' => now(),
            ];

            if ($next === 'statement_matched') {

                if (!(new TransferOwnershipPolicy())->matches(
                    $order,
                    $record
                )) {
                    $this->reject(
                        'Verified customer ownership is required.'
                    );
                }

                if (!(new TransferOwnershipPolicy())->independentReviewer(
                    $actorId,
                    (int) $record->user_id,
                    (int) $record->reviewed_by
                )) {
                    $this->reject(
                        'A different authorized reviewer is required.'
                    );
                }

                $expected = [
                    'provider' => $record->provider,
                    'receiving_account_id' =>
                        $record->receiving_account_id,
                    'reference' => $record->reference,
                    'amount_minor' => (int) $record->amount_minor,
                    'currency' => $record->currency,
                ];

                $statement = [
                    'provider' => $data['provider'],
                    'receiving_account_id' =>
                        $data['receiving_account_id'],
                    'reference' => $data['reference'],
                    'amount_minor' => (int) $data['amount_minor'],
                    'currency' => $data['currency'],
                    'direction' => $data['direction'],
                    'status' => $data['statement_status'],
                    'statement_reference' =>
                        trim($data['statement_reference']),
                ];

                if (!(new TransferStatementPolicy())->matches(
                    $expected,
                    $statement
                )) {
                    $this->reject(
                        'Statement does not match the transfer.'
                    );
                }

                $fingerprint = hash('sha256', json_encode([
                    $record->provider,
                    $record->receiving_account_id,
                    strtoupper($statement['statement_reference']),
                ], JSON_THROW_ON_ERROR));

                $duplicate = DB::table('payment_transfer_records')
                    ->where('statement_fingerprint', $fingerprint)
                    ->where('id', '!=', $record->id)
                    ->exists();

                if ($duplicate) {
                    $this->reject(
                        'Statement reference is already registered.'
                    );
                }

                $changes['statement_reference'] =
                    $statement['statement_reference'];

                $changes['statement_fingerprint'] = $fingerprint;
            }

            try {
                DB::table('payment_transfer_records')
                    ->where('id', $record->id)
                    ->update($changes);
            } catch (\Illuminate\Database\QueryException $exception) {
                if ((int) ($exception->errorInfo[1] ?? 0) === 1062) {
                    $this->reject(
                        'Statement reference is already registered.'
                    );
                }

                throw $exception;
            }

            DB::table('payment_transfer_reviews')->insert([
                'transfer_id' => $record->id,
                'actor_id' => $actorId,
                'previous_status' => $record->status,
                'next_status' => $next,
                'notes' => $data['notes'],
                'statement_fingerprint' =>
                    $changes['statement_fingerprint'] ?? null,
                'created_at' => now(),
            ]);

            return DB::table('payment_transfer_records')
                ->where('id', $record->id)
                ->first();
        }, 3);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'transfer' => $message,
        ]);
    }
}