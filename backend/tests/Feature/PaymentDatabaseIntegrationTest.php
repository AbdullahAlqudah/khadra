<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class PaymentDatabaseIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertTrue(app()->environment('testing'));

        $database = DB::connection()->getDatabaseName();

        $this->assertTrue(
            $database === ':memory:'
            || $database === 'khadra_testing_wamp_20261216_141205',
            'Unsafe test database: ' . $database
        );
    }

    public function test_external_payment_table_exists(): void
    {
        $this->assertTrue(
            Schema::hasTable('external_payment_events')
        );
    }

    public function test_transfer_table_exists(): void
    {
        $this->assertTrue(
            Schema::hasTable('payment_transfer_records')
        );
    }

    public function test_external_event_duplicate_is_prevented(): void
    {
        DB::beginTransaction();

        try {
            $eventId = 'evt_' . Str::random(32);

            $data = [
                'public_id' => (string) Str::ulid(),
                'provider' => 'stripe',
                'provider_event_id' => $eventId,
                'event_type' => 'payment_intent.succeeded',
                'provider_object_id' => 'pi_example123',
                'live_mode' => false,
                'payload_digest' => str_repeat('a', 64),
                'status' => 'received',
                'received_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ];

            DB::table('external_payment_events')->insert($data);

            $data['public_id'] = (string) Str::ulid();

            $this->expectException(
                \Illuminate\Database\QueryException::class
            );

            DB::table('external_payment_events')->insert($data);

        } finally {
            DB::rollBack();
        }
    }

    public function test_payment_monitors_are_readable(): void
    {
        $external = app(
            \App\Modules\Commerce\Payments\ExternalPaymentMonitor::class
        )->inspect();

        $transfers = app(
            \App\Modules\Commerce\Payments\TransferFinancialMonitor::class
        )->inspect();

        $this->assertArrayHasKey('events', $external);
        $this->assertArrayHasKey('groups', $transfers);

        $this->assertFalse(
            $external['live_checkout_enabled']
        );

        $this->assertFalse(
            $transfers['verified_revenue_available']
        );
    }
}