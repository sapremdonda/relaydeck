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
