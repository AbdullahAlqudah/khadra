<?php

return [
    'sandbox_payments' => [
        'enabled' => env('MARKETPLACE_SANDBOX_PAYMENTS', false),
        'webhook_secret' => env('MARKETPLACE_SANDBOX_WEBHOOK_SECRET'),
    ],
    'sandbox_settlement' => [
        'commission_bps' => env('MARKETPLACE_SANDBOX_COMMISSION_BPS'),
        'return_days' => env('MARKETPLACE_SANDBOX_RETURN_DAYS'),
    ],
];
