<?php

return [
    // An API key from the BudgiePay dashboard (API keys & webhooks), e.g. bk_live_…
    'api_key' => env('BUDGIEPAY_API_KEY'),

    // The signing secret shown when you add a webhook endpoint. While you
    // rotate it, list both, comma-separated: "whsec_new,whsec_old".
    'webhook_secret' => env('BUDGIEPAY_WEBHOOK_SECRET'),

    // Where the webhook route is mounted. Set to null to register your own.
    'webhook_path' => env('BUDGIEPAY_WEBHOOK_PATH', 'budgiepay/webhook'),

    // Reject deliveries whose timestamp is older than this many seconds.
    'webhook_tolerance' => 300,

    'api_base' => env('BUDGIEPAY_API_BASE', 'https://api.budgiepay.online'),
    'app_base' => env('BUDGIEPAY_APP_BASE', 'https://budgiepay.online'),
];
