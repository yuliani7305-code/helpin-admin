<?php

return [
    'gateway' => env('PAYMENT_GATEWAY', 'midtrans'),
    'currency' => env('PAYMENT_CURRENCY', 'IDR'),
    'expiry_minutes' => (int) env('PAYMENT_EXPIRY_MINUTES', 60),

    'methods' => [
        'wallet' => [
            'label' => 'Saldo HELP-IN',
            'type' => 'wallet',
            'enabled' => env('PAYMENT_WALLET_ENABLED', true),
        ],
        'cash' => [
            'label' => 'Cash',
            'type' => 'cash',
            'enabled' => env('PAYMENT_CASH_ENABLED', true),
        ],
        'qris' => [
            'label' => 'QRIS',
            'type' => 'qris',
            'enabled' => env('PAYMENT_QRIS_ENABLED', true),
        ],
        'gopay' => [
            'label' => 'GoPay',
            'type' => 'ewallet',
            'enabled' => env('PAYMENT_GOPAY_ENABLED', true),
        ],
        'ovo' => [
            'label' => 'OVO',
            'type' => 'ewallet',
            'enabled' => env('PAYMENT_OVO_ENABLED', true),
        ],
        'dana' => [
            'label' => 'DANA',
            'type' => 'ewallet',
            'enabled' => env('PAYMENT_DANA_ENABLED', true),
        ],
        'shopeepay' => [
            'label' => 'ShopeePay',
            'type' => 'ewallet',
            'enabled' => env('PAYMENT_SHOPEEPAY_ENABLED', true),
        ],
        'bca' => [
            'label' => 'BCA Virtual Account',
            'type' => 'bank_transfer',
            'enabled' => env('PAYMENT_BCA_ENABLED', true),
        ],
        'mandiri' => [
            'label' => 'Mandiri Bill Payment',
            'type' => 'bank_transfer',
            'enabled' => env('PAYMENT_MANDIRI_ENABLED', true),
        ],
    ],

    'midtrans' => [
        'server_key' => env('MIDTRANS_SERVER_KEY'),
        'client_key' => env('MIDTRANS_CLIENT_KEY'),
        'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
        'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
        'sandbox_url' => env('MIDTRANS_SANDBOX_URL', 'https://api.sandbox.midtrans.com'),
        'production_url' => env('MIDTRANS_PRODUCTION_URL', 'https://api.midtrans.com'),
    ],
];
