<?php

return [
    'default_district_code' => '140105',

    /*
    | Perímetro aproximado del distrito José Leonardo Ortiz (Chiclayo, Lambayeque)
    | para resaltar el área en el explorador de mapas.
    */
    'district_boundaries' => [
        '140105' => [
            ['latitude' => -6.7348, 'longitude' => -79.8715],
            ['latitude' => -6.7336, 'longitude' => -79.8480],
            ['latitude' => -6.7362, 'longitude' => -79.8185],
            ['latitude' => -6.7528, 'longitude' => -79.8120],
            ['latitude' => -6.7715, 'longitude' => -79.8240],
            ['latitude' => -6.7768, 'longitude' => -79.8465],
            ['latitude' => -6.7720, 'longitude' => -79.8680],
            ['latitude' => -6.7545, 'longitude' => -79.8760],
        ],
    ],

    'default_map_view' => [
        'latitude' => -6.7535,
        'longitude' => -79.8435,
        'zoom' => 14,
    ],
];
