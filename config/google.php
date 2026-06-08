<?php

$rawClientIds = env('GOOGLE_CLIENT_IDS') ?: env('GOOGLE_CLIENT_ID') ?: env('GOOGLE_WEB_CLIENT_ID') ?: '';

$clientIds = array_filter(array_map(
    'trim',
    explode(',', $rawClientIds)
));

return [
    'auth' => [
        'web_client_id' => env('GOOGLE_WEB_CLIENT_ID') ?: env('GOOGLE_CLIENT_ID') ?: end($clientIds) ?: null,
        'client_ids' => $clientIds,
    ],

    'maps' => [
        'browser_key' => env('GOOGLE_MAPS_BROWSER_KEY', env('GOOGLE_MAPS_API_KEY')),
        'server_key' => env('GOOGLE_MAPS_SERVER_KEY', env('GOOGLE_MAPS_API_KEY')),
        'country' => env('GOOGLE_MAPS_COUNTRY', 'ID'),
        'language' => env('GOOGLE_MAPS_LANGUAGE', 'id'),
        'default_center' => [
            'lat' => (float) env('GOOGLE_MAPS_DEFAULT_LAT', -6.200000),
            'lng' => (float) env('GOOGLE_MAPS_DEFAULT_LNG', 106.816666),
        ],
    ],
];
