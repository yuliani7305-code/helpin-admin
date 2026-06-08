<?php

return [
    'chat_poll_seconds' => (int) env('MOBILE_CHAT_POLL_SECONDS', 2),
    'tracking_poll_seconds' => (int) env('MOBILE_TRACKING_POLL_SECONDS', 8),
    'attachment_disk' => env('CHAT_ATTACHMENT_DISK', 'public'),

    'push' => [
        'provider' => env('PUSH_PROVIDER', 'fcm'),
        'enabled' => env('PUSH_ENABLED', false),
        'fcm_project_id' => env('FCM_PROJECT_ID'),
        'fcm_credentials' => env('FCM_CREDENTIALS'),
    ],
];
