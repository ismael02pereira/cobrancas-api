<?php

return [
    // Percentuais em pontos-base: 200 = 2,00%.
    'default_fine_bps' => 200,
    'default_monthly_interest_bps' => 100,

    'webhook_secret' => env('PAYMENT_WEBHOOK_SECRET'),
];
