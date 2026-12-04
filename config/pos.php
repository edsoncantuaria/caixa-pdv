<?php

return [
    'version' => '0.1.0',

    'currency' => 'BRL',
    'timezone' => env('APP_TIMEZONE', 'America/Sao_Paulo'),

    'mei_annual_limit_cents' => (int) env('POS_MEI_ANNUAL_LIMIT_CENTS', 8100000),
    'cashier_withdrawal_limit_cents' => (int) env('POS_CASHIER_WITHDRAWAL_LIMIT_CENTS', 30000),

    'drivers' => [
        'printer' => env('POS_PRINTER_DRIVER', 'browser'),
        'payment' => env('POS_PAYMENT_DRIVER', 'manual'),
        'notification' => env('POS_NOTIFICATION_DRIVER', 'mail'),
        'fiscal' => env('POS_FISCAL_DRIVER', 'none'),
        'erp' => env('POS_ERP_DRIVER', 'none'),
    ],

    'webhooks' => [
        'timeout_seconds' => (int) env('POS_WEBHOOK_TIMEOUT', 5),
        'max_attempts' => (int) env('POS_WEBHOOK_MAX_ATTEMPTS', 3),
    ],
];
