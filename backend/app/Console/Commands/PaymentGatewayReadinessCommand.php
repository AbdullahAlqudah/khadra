<?php

namespace App\Console\Commands;

use App\Modules\Finance\Payments\PaymentGatewayRegistry;
use Illuminate\Console\Command;

class PaymentGatewayReadinessCommand extends Command
{
    protected $signature = 'khadra:payment-gateway-readiness';

    protected $description =
        'Inspect payment gateway foundation readiness without exposing secrets';

    public function handle(
        PaymentGatewayRegistry $registry
    ): int {
        $this->table(
            [
                'Provider',
                'Configured',
                'Adapter registered',
                'Available',
            ],
            array_map(
                static fn (array $row): array => [
                    $row['label'],
                    $row['configured_enabled'] ? 'Yes' : 'No',
                    $row['adapter_registered'] ? 'Yes' : 'No',
                    $row['available'] ? 'Yes' : 'No',
                ],
                $registry->readiness()
            )
        );

        $this->info(
            'Live gateway foundation enabled: '
            .(
                config('payment_gateways.live_enabled') === true
                    ? 'YES'
                    : 'NO'
            )
        );

        return self::SUCCESS;
    }
}