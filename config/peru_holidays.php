<?php

return [
  
    'country_code' => env('PERU_HOLIDAYS_COUNTRY', 'PE'),

    'nager' => [
        'base_url' => env('PERU_HOLIDAYS_API_URL', 'https://date.nager.at/api/v3'),
        'timeout' => (int) env('PERU_HOLIDAYS_API_TIMEOUT', 12),
    ],

 
    'fallback_years' => [
        2026 => [
            ['date' => '2026-01-01', 'description' => 'Año Nuevo'],
            ['date' => '2026-05-01', 'description' => 'Día del Trabajo'],
            ['date' => '2026-07-28', 'description' => 'Fiestas Patrias'],
            ['date' => '2026-07-29', 'description' => 'Fiestas Patrias'],
            ['date' => '2026-12-25', 'description' => 'Navidad'],
        ],
    ],
];
