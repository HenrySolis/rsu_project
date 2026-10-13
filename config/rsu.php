<?php

/*
|--------------------------------------------------------------------------
| Reglas de negocio del sistema RSU
|--------------------------------------------------------------------------
| Centraliza los valores que el negocio puede cambiar sin tocar código.
*/

return [

    'municipality' => 'Municipalidad Distrital de José Leonardo Ortiz',

    'contracts' => [
        // Meses que deben pasar desde que vence un contrato eventual para volver a contratar al mismo personal con otro eventual.
        'temporary_gap_months' => 2,
    ],

    'attendance' => [
        // Segundos mínimos entre dos marcaciones del mismo personal (evita dobles clics en el kiosco).
        'cooldown_seconds' => 60,
    ],

    'vehicles' => [
        'min_year' => 1990,
        'image_max_kb' => 4096,
    ],

    'vacations' => [
        // Días de vacaciones por año de servicio.
        'days_per_year' => 30,
    ],

    'staff' => [
        'min_age' => 18,
    ],

    'zones' => [
        'center' => [-6.77, -79.84],
        'bounds' => [
            [-6.82, -79.90],
            [-6.73, -79.80],
        ],
    ],

];
