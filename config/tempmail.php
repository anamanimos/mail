<?php

return [
    'mail_domain' => env('MAIL_DOMAIN', 'example.com'),
    'ingest_hmac_secret' => env('INGEST_HMAC_SECRET', ''),
    'accept_policy' => env('ACCEPT_POLICY', 'registered_only'),
    'retention_days' => (int) env('RETENTION_DAYS', 0),
    'max_messages_per_address' => (int) env('MAX_MESSAGES_PER_ADDRESS', 0),
    'max_timestamp_skew_seconds' => 300,
    'attachment_disk' => env('TEMPMAIL_ATTACHMENT_DISK', 'local'),
];
