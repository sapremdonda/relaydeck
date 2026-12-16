<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Team accounts
    |--------------------------------------------------------------------------
    |
    | Require new sign-ups to confirm their e-mail address before using the
    | board. Keep this on in production. People who join through a team
    | invitation are verified automatically.
    |
    */

    'verify_emails' => (bool) env('RELAYDECK_VERIFY_EMAILS', true),

    /*
    |--------------------------------------------------------------------------
    | Billing (Razorpay)
    |--------------------------------------------------------------------------
    |
    | One plan with a free trial. Turn billing off for self-hosted installs
    | and every workspace gets full access forever.
    |
    | Create the plan once with `php artisan relaydeck:razorpay-plan` and put
    | the printed id in RAZORPAY_PLAN_ID. Amounts are in paise.
    |
    */

    'billing' => [
        'enabled' => (bool) env('RELAYDECK_BILLING', false),
        'trial_days' => (int) env('RELAYDECK_TRIAL_DAYS', 14),
        'plan' => [
            'name' => env('RELAYDECK_PLAN_NAME', 'RelayDeck'),
            'amount' => (int) env('RELAYDECK_PLAN_AMOUNT', 99900),
            'currency' => env('RELAYDECK_PLAN_CURRENCY', 'INR'),
            'interval' => 'monthly',
        ],
    ],

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'plan_id' => env('RAZORPAY_PLAN_ID'),
        'base_url' => env('RAZORPAY_BASE_URL', 'https://api.razorpay.com/v1'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Operator details (public pages, policies and e-mails)
    |--------------------------------------------------------------------------
    */

    'operator' => [
        'name' => env('RELAYDECK_OPERATOR_NAME', 'RelayDeck'),
        'email' => env('RELAYDECK_SUPPORT_EMAIL', 'hello@example.com'),
        'address' => env('RELAYDECK_OPERATOR_ADDRESS', ''),
        'jurisdiction' => env('RELAYDECK_JURISDICTION', 'India'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Client Portal
    |--------------------------------------------------------------------------
    |
    | Magic-link tokens are 64 hex characters (256 bits of entropy). Only a
    | SHA-256 hash is used for lookups; the plain token is stored encrypted
    | so team members can copy the link again from the board.
    |
    */

    'portal' => [
        'token_ttl_days' => (int) env('RELAYDECK_PORTAL_TOKEN_TTL_DAYS', 30),
        'rate_limit_per_minute' => (int) env('RELAYDECK_PORTAL_RATE_LIMIT', 60),
    ],

    /*
    |--------------------------------------------------------------------------
    | Document Uploads
    |--------------------------------------------------------------------------
    */

    'uploads' => [
        'disk' => env('RELAYDECK_UPLOAD_DISK', 'local'),
        'max_kilobytes' => (int) env('RELAYDECK_UPLOAD_MAX_KB', 20480),
        'allowed_extensions' => [
            'pdf', 'jpg', 'jpeg', 'png', 'webp', 'heic',
            'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt',
        ],
        // Only these types are ever rendered inline in the browser. Everything
        // else is forced to download to avoid content-sniffing / XSS issues.
        'inline_mime_types' => [
            'application/pdf', 'image/png', 'image/jpeg', 'image/webp', 'image/gif',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Reminders
    |--------------------------------------------------------------------------
    |
    | Cards that sit in `docs_pending` longer than `stale_after_hours` receive a
    | reminder. A client is reminded again only after another full interval.
    |
    */

    'reminders' => [
        'stale_after_hours' => (int) env('RELAYDECK_REMINDER_AFTER_HOURS', 48),
        'send_at' => env('RELAYDECK_REMINDER_SEND_AT', '09:00'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Default checklist for new client cards
    |--------------------------------------------------------------------------
    */

    'default_checklist' => [
        ['title' => 'Signed engagement letter', 'description' => 'Signed copy of the engagement letter / service agreement.', 'is_required' => true],
        ['title' => 'Company registration certificate', 'description' => 'Certificate of incorporation or business registration.', 'is_required' => true],
        ['title' => 'Government-issued ID', 'description' => 'Passport or national ID of the primary contact.', 'is_required' => true],
        ['title' => 'Brand assets', 'description' => 'Logo files and brand guidelines, if available.', 'is_required' => false],
    ],

];
