<?php

return [
    'live_enabled' => false,

    'providers' => [
        'stripe' => [
            'label' => 'Stripe',
            'adapter_ready' => false,
            'enabled' => false,
        ],

        'paytabs' => [
            'label' => 'PayTabs',
            'adapter_ready' => false,
            'enabled' => false,
        ],

        'hyperpay' => [
            'label' => 'HyperPay',
            'adapter_ready' => false,
            'enabled' => false,
        ],

        'paypal' => [
            'label' => 'PayPal',
            'adapter_ready' => false,
            'enabled' => false,
        ],
    ],
];