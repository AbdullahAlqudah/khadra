<?php

namespace App\Modules\Commerce\Payments;

final class PaymentAvailabilityService
{
    public function __construct(
        private readonly PaymentGatewayRegistry $registry
    ) {}

    public function methods(): array
    {
        $methods = [
            'sandbox' => [
                'name_en' => 'Test payment',
                'name_ar' => 'دفع تجريبي',
                'type' => 'simulation',
            ],
            'stripe' => [
                'name_en' => 'Credit / Debit Card',
                'name_ar' => 'البطاقات البنكية',
                'type' => 'online',
            ],
            'cliq' => [
                'name_en' => 'CliQ',
                'name_ar' => 'كليك',
                'type' => 'transfer',
            ],
            'orange_money' => [
                'name_en' => 'Orange Money',
                'name_ar' => 'أورنج موني',
                'type' => 'transfer',
            ],
            'bank_transfer' => [
                'name_en' => 'Bank Transfer',
                'name_ar' => 'تحويل بنكي',
                'type' => 'transfer',
            ],
            'wallet' => [
                'name_en' => 'Khadra Wallet',
                'name_ar' => 'محفظة خضراء',
                'type' => 'wallet',
            ],
        ];

        $result = [];

        foreach ($methods as $provider => $details) {
            if (!$this->registry->enabled($provider)) {
                continue;
            }

            $result[] = array_merge($details, [
                'provider' => $provider,
                'available' => true,
                'simulation' => $provider === 'sandbox',
            ]);
        }

        return $result;
    }

    public function available(string $provider): bool
    {
        return $this->registry->enabled($provider);
    }
}