<?php

return [

    'sandbox' => [
        'enabled' => env('KHADRA_SANDBOX_ENABLED', false),
    ],

    'stripe' => [
        'enabled' => env('KHADRA_STRIPE_ENABLED', false),
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],

    'orange_money' => [
        'receiving_account_id' => env('KHADRA_ORANGE_MONEY_RECEIVING_ACCOUNT_ID'),
        'enabled' => env('KHADRA_ORANGE_MONEY_ENABLED', false),
    ],

    'cliq' => [
        'receiving_account_id' => env('KHADRA_CLIQ_RECEIVING_ACCOUNT_ID'),
        'enabled' => env('KHADRA_CLIQ_ENABLED', false),
        'manual_verification' => true,
    ],

    'bank_transfer' => [
        'receiving_account_id' => env('KHADRA_BANK_TRANSFER_RECEIVING_ACCOUNT_ID'),
        'enabled' => env('KHADRA_BANK_TRANSFER_ENABLED', false),
        'manual_verification' => true,
    ],

    'wallet' => [
        'enabled' => env('KHADRA_WALLET_ENABLED', false),
    ],

];