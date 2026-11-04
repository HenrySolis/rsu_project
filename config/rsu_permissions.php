<?php

/**
 * Estructura de permisos para la UI de Avance 07 (coincide con los diseños del proyecto).
 */
return [
    'modules' => [
        [
            'key' => 'users_mgmt',
            'title' => 'Gestión de Usuarios',
            'icon' => 'bi-people-fill',
            'groups' => [
                [
                    'title' => 'Usuarios',
                    'permissions' => [
                        ['name' => 'users.view', 'label' => 'Ver Usuarios', 'tone' => 'view'],
                        ['name' => 'users.create', 'label' => 'Crear Usuarios', 'tone' => 'create'],
                        ['name' => 'users.edit', 'label' => 'Editar Usuarios', 'tone' => 'edit'],
                        ['name' => 'users.delete', 'label' => 'Eliminar Usuarios', 'tone' => 'delete'],
                        ['name' => 'users.manage', 'label' => 'Gestionar Permisos de Usuarios', 'tone' => 'manage'],
                    ],
                ],
            ],
        ],
        [
            'key' => 'vehicles',
            'title' => 'Gestión de Vehículos',
            'icon' => 'bi-car-front-fill',
            'groups' => [
                [
                    'title' => 'Colores',
                    'permissions' => [
                        ['name' => 'colors.view', 'label' => 'Ver Colores', 'tone' => 'view'],
                        ['name' => 'colors.create', 'label' => 'Crear Colores', 'tone' => 'create'],
                        ['name' => 'colors.edit', 'label' => 'Editar Colores', 'tone' => 'edit'],
                        ['name' => 'colors.delete', 'label' => 'Eliminar Colores', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Marcas',
                    'permissions' => [
                        ['name' => 'brands.view', 'label' => 'Ver Marcas', 'tone' => 'view'],
                        ['name' => 'brands.create', 'label' => 'Crear Marcas', 'tone' => 'create'],
                        ['name' => 'brands.edit', 'label' => 'Editar Marcas', 'tone' => 'edit'],
                        ['name' => 'brands.delete', 'label' => 'Eliminar Marcas', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Modelos',
                    'permissions' => [
                        ['name' => 'brandmodels.view', 'label' => 'Ver Modelos', 'tone' => 'view'],
                        ['name' => 'brandmodels.create', 'label' => 'Crear Modelos', 'tone' => 'create'],
                        ['name' => 'brandmodels.edit', 'label' => 'Editar Modelos', 'tone' => 'edit'],
                        ['name' => 'brandmodels.delete', 'label' => 'Eliminar Modelos', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Tipos de Vehículos',
                    'permissions' => [
                        ['name' => 'vehicletypes.view', 'label' => 'Ver Tipos de Vehículos', 'tone' => 'view'],
                        ['name' => 'vehicletypes.create', 'label' => 'Crear Tipos de Vehículos', 'tone' => 'create'],
                        ['name' => 'vehicletypes.edit', 'label' => 'Editar Tipos de Vehículos', 'tone' => 'edit'],
                        ['name' => 'vehicletypes.delete', 'label' => 'Eliminar Tipos de Vehículos', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Vehículos',
                    'permissions' => [
                        ['name' => 'vehicles.view', 'label' => 'Ver Vehículos', 'tone' => 'view'],
                        ['name' => 'vehicles.create', 'label' => 'Crear Vehículos', 'tone' => 'create'],
                        ['name' => 'vehicles.edit', 'label' => 'Editar Vehículos', 'tone' => 'edit'],
                        ['name' => 'vehicles.delete', 'label' => 'Eliminar Vehículos', 'tone' => 'delete'],
                        ['name' => 'vehicles.manage-images', 'label' => 'Gestionar Imágenes de Vehículos', 'tone' => 'manage'],
                    ],
                ],
                [
                    'title' => 'Mantenimientos',
                    'permissions' => [
                        ['name' => 'maintenances.view', 'label' => 'Ver Mantenimientos', 'tone' => 'view'],
                        ['name' => 'maintenances.create', 'label' => 'Crear Mantenimientos', 'tone' => 'create'],
                        ['name' => 'maintenances.edit', 'label' => 'Editar Mantenimientos', 'tone' => 'edit'],
                        ['name' => 'maintenances.delete', 'label' => 'Eliminar Mantenimientos', 'tone' => 'delete'],
                    ],
                ],
            ],
        ],
        [
            'key' => 'staff',
            'title' => 'Gestión de Personal',
            'icon' => 'bi-person-badge-fill',
            'groups' => [
                [
                    'title' => 'Tipos de Personal',
                    'permissions' => [
                        ['name' => 'employeetypes.view', 'label' => 'Ver Tipos de Personal', 'tone' => 'view'],
                        ['name' => 'employeetypes.create', 'label' => 'Crear Tipos de Personal', 'tone' => 'create'],
                        ['name' => 'employeetypes.edit', 'label' => 'Editar Tipos de Personal', 'tone' => 'edit'],
                        ['name' => 'employeetypes.delete', 'label' => 'Eliminar Tipos de Personal', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Personal',
                    'permissions' => [
                        ['name' => 'employees.view', 'label' => 'Ver Personal', 'tone' => 'view'],
                        ['name' => 'employees.create', 'label' => 'Crear Personal', 'tone' => 'create'],
                        ['name' => 'employees.edit', 'label' => 'Editar Personal', 'tone' => 'edit'],
                        ['name' => 'employees.delete', 'label' => 'Eliminar Personal', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Contratos',
                    'permissions' => [
                        ['name' => 'contracts.view', 'label' => 'Ver Contratos', 'tone' => 'view'],
                        ['name' => 'contracts.create', 'label' => 'Crear Contratos', 'tone' => 'create'],
                        ['name' => 'contracts.edit', 'label' => 'Editar Contratos', 'tone' => 'edit'],
                        ['name' => 'contracts.delete', 'label' => 'Eliminar Contratos', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Asistencia',
                    'permissions' => [
                        ['name' => 'attendances.view', 'label' => 'Ver Asistencia', 'tone' => 'view'],
                        ['name' => 'attendances.create', 'label' => 'Registrar Asistencia', 'tone' => 'create'],
                        ['name' => 'attendances.edit', 'label' => 'Editar Asistencia', 'tone' => 'edit'],
                        ['name' => 'attendances.delete', 'label' => 'Eliminar Asistencia', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Vacaciones',
                    'permissions' => [
                        ['name' => 'vacations.view', 'label' => 'Ver Vacaciones', 'tone' => 'view'],
                        ['name' => 'vacations.create', 'label' => 'Crear Vacaciones', 'tone' => 'create'],
                        ['name' => 'vacations.edit', 'label' => 'Editar Vacaciones', 'tone' => 'edit'],
                        ['name' => 'vacations.delete', 'label' => 'Eliminar Vacaciones', 'tone' => 'delete'],
                    ],
                ],
            ],
        ],
        [
            'key' => 'scheduling',
            'title' => 'Gestión de Programación',
            'icon' => 'bi-calendar-week-fill',
            'groups' => [
                [
                    'title' => 'Turnos',
                    'permissions' => [
                        ['name' => 'shifts.view', 'label' => 'Ver Turnos', 'tone' => 'view'],
                        ['name' => 'shifts.create', 'label' => 'Crear Turnos', 'tone' => 'create'],
                        ['name' => 'shifts.edit', 'label' => 'Editar Turnos', 'tone' => 'edit'],
                        ['name' => 'shifts.delete', 'label' => 'Eliminar Turnos', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Zonas',
                    'permissions' => [
                        ['name' => 'zones.view', 'label' => 'Ver Zonas', 'tone' => 'view'],
                        ['name' => 'zones.create', 'label' => 'Crear Zonas', 'tone' => 'create'],
                        ['name' => 'zones.edit', 'label' => 'Editar Zonas', 'tone' => 'edit'],
                        ['name' => 'zones.delete', 'label' => 'Eliminar Zonas', 'tone' => 'delete'],
                        ['name' => 'zones.map-view', 'label' => 'Ver Mapa de Zonas', 'tone' => 'manage'],
                    ],
                ],
                [
                    'title' => 'Ubigeo',
                    'permissions' => [
                        ['name' => 'ubigeo.view', 'label' => 'Ver Ubigeo', 'tone' => 'view'],
                        ['name' => 'ubigeo.create', 'label' => 'Crear Ubigeo', 'tone' => 'create'],
                        ['name' => 'ubigeo.edit', 'label' => 'Editar Ubigeo', 'tone' => 'edit'],
                        ['name' => 'ubigeo.delete', 'label' => 'Eliminar Ubigeo', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Feriados',
                    'permissions' => [
                        ['name' => 'holidays.view', 'label' => 'Ver Feriados', 'tone' => 'view'],
                        ['name' => 'holidays.create', 'label' => 'Crear Feriados', 'tone' => 'create'],
                        ['name' => 'holidays.edit', 'label' => 'Editar Feriados', 'tone' => 'edit'],
                        ['name' => 'holidays.delete', 'label' => 'Eliminar Feriados', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Grupos de Personal',
                    'permissions' => [
                        ['name' => 'employeegroups.view', 'label' => 'Ver Grupos de Personal', 'tone' => 'view'],
                        ['name' => 'employeegroups.create', 'label' => 'Crear Grupos', 'tone' => 'create'],
                        ['name' => 'employeegroups.edit', 'label' => 'Editar Grupos', 'tone' => 'edit'],
                        ['name' => 'employeegroups.delete', 'label' => 'Eliminar Grupos', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Programación',
                    'permissions' => [
                        ['name' => 'scheduling.view', 'label' => 'Ver Programación', 'tone' => 'view'],
                        ['name' => 'scheduling.create', 'label' => 'Crear Programación', 'tone' => 'create'],
                        ['name' => 'scheduling.edit', 'label' => 'Editar Programación', 'tone' => 'edit'],
                        ['name' => 'scheduling.delete', 'label' => 'Eliminar Programación', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Dashboard',
                    'permissions' => [
                        ['name' => 'dashboard.view', 'label' => 'Ver Dashboard', 'tone' => 'view'],
                    ],
                ],
            ],
        ],
        [
            'key' => 'changes',
            'title' => 'Gestión de Cambios',
            'icon' => 'bi-arrow-left-right',
            'groups' => [
                [
                    'title' => 'Motivos',
                    'permissions' => [
                        ['name' => 'reasons.view', 'label' => 'Ver Motivos', 'tone' => 'view'],
                        ['name' => 'reasons.create', 'label' => 'Crear Motivos', 'tone' => 'create'],
                        ['name' => 'reasons.edit', 'label' => 'Editar Motivos', 'tone' => 'edit'],
                        ['name' => 'reasons.delete', 'label' => 'Eliminar Motivos', 'tone' => 'delete'],
                    ],
                ],
                [
                    'title' => 'Cambios de Programación',
                    'permissions' => [
                        ['name' => 'scheduling-changes.view', 'label' => 'Ver Cambios', 'tone' => 'view'],
                        ['name' => 'scheduling-changes.create', 'label' => 'Crear Cambios', 'tone' => 'create'],
                        ['name' => 'scheduling-changes.edit', 'label' => 'Editar Cambios', 'tone' => 'edit'],
                        ['name' => 'scheduling-changes.delete', 'label' => 'Eliminar Cambios', 'tone' => 'delete'],
                    ],
                ],
            ],
        ],
    ],
];
