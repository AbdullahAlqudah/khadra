<?php

namespace App\Modules\Commerce\Payments;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

final class TransferSubmissionService
{
    public function submit(
        int $userId,
        string $orderPublicId,
        array $input,
        ?int $customerId = null
    ): object {
        $data = Validator::make($input, [
            'provider' => [
                'required',
                'in:cliq,orange_money,bank_transfer',
            ],
            'reference' => [
                'required',
                'string',
                'max:100',
            ],
        ])->validate();

        $provider = $data['provider'];

        app(PaymentGatewayRegistry::class)
            ->assertEnabled($provider);

        abort_unless($customerId !== null && $customerId > 0, 403);

        $account = config(
            "khadra-payments.{$provider}.receiving_account_id"
        );

        if (
            config("khadra-payments.{$provider}.enabled") !== true
            || !is_string($account)
            || trim($account) === ''
            || strlen($account) > 100
        ) {
            $this->reject('Transfer provider is unavailable.');
        }

        try {
            $policy = new TransferReferencePolicy();

            $reference = $policy->normalize(
                $data['reference']
            );

            $fingerprint = $policy->fingerprint(
                provider: $provider,
                reference: $reference,
                receivingAccountId: $account
            );
        } catch (\InvalidArgumentException) {
            $this->reject('Invalid transfer reference.');
        }

        return DB::transaction(function () use (
            $userId,
            $customerId,
            $orderPublicId,
            $provider,
            $account,
            $reference,
            $fingerprint
        ) {
            $order = DB::table('marketplace_orders')
                ->where('public_id', $orderPublicId)
                ->where('customer_id', $customerId)
                ->lockForUpdate()
                ->first();

            abort_unless($order, 404);

            $existing = DB::table('payment_transfer_records')
                ->where('reference_fingerprint', $fingerprint)
                ->first();

            if ($existing) {
                if (
                    (int) $existing->user_id !== $userId
                    || !(new TransferOwnershipPolicy())->matches(
                        $order,
                        $existing
                    )
                    || (int) $existing->marketplace_order_id
                        !== (int) $order->id
                ) {
                    $this->reject(
                        'Transfer reference is unavailable.'
                    );
                }

                return $existing;
            }

            if (
                $order->status !== 'pending_payment'
                || !$order->expires_at
                || now()->utc()->greaterThanOrEqualTo(
                    \Carbon\CarbonImmutable::parse(
                        $order->expires_at,
                        'UTC'
                    )
                )
            ) {
                $this->reject('Order is not payable.');
            }

            $existingPayment = DB::table('marketplace_payment_attempts')
                ->where('marketplace_order_id', $order->id)
                ->whereIn('status', ['pending', 'captured'])
                ->lockForUpdate()
                ->first();

            if ($existingPayment) {
                $this->reject(
                    'Another payment attempt already exists.'
                );
            }

            $pending = DB::table('payment_transfer_records')
                ->where('marketplace_order_id', $order->id)
                ->whereIn('status', [
                    'submitted',
                    'under_review',
                    'statement_matched',
                    'reconciled',
                ])
                ->exists();

            if ($pending) {
                $this->reject(
                    'An existing transfer requires review.'
                );
            }

            $currency = DB::table('currencies')
                ->where('id', $order->currency_id)
                ->value('code');

            $amount = (int) $order->total_minor;

            try {
                (new PaymentAmountPolicy())->validate(
                    $amount,
                    (string) $currency
                );
            } catch (\InvalidArgumentException) {
                $this->reject('Invalid order amount.');
            }

            $table = DB::table('payment_transfer_records');

            $publicId = (string) Str::ulid();

            $table->upsert([[
                'public_id' => $publicId,
                'user_id' => $userId,
                'customer_id' => $customerId,
                'customer_binding_verified_at' => now(),
                'marketplace_order_id' => $order->id,
                'provider' => $provider,
                'receiving_account_id' => $account,
                'reference' => $reference,
                'reference_fingerprint' => $fingerprint,
                'amount_minor' => $amount,
                'currency' => $currency,
                'status' => 'submitted',
                'submitted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]], [
                'reference_fingerprint',
            ], [
                'reference_fingerprint',
            ]);

            $record = DB::table('payment_transfer_records')
                ->where('reference_fingerprint', $fingerprint)
                ->lockForUpdate()
                ->first();

            if (
                !$record
                || (int) $record->user_id !== $userId
                || (int) $record->marketplace_order_id
                    !== (int) $order->id
            ) {
                $this->reject(
                    'Transfer reference is unavailable.'
                );
            }

            return $record;
        }, 3);
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages([
            'transfer' => $message,
        ]);
    }
}