<?php

/**
 * Permiso requerido por ruta con nombre (admin.*).
 * Las rutas CRUD estándar (admin.colors.index, etc.) se resuelven en RsuRoutePermission.
 */
return [
    'overrides' => [
        'admin.attendances.kiosk' => 'attendances.view',
        'admin.attendances.kiosk.process' => 'attendances.create',
        'admin.employees.status' => 'employees.edit',
        'admin.vacations.approve' => 'vacations.edit',
        'admin.vacations.reject' => 'vacations.edit',
        'admin.holidays.load-peru' => 'holidays.create',
        'admin.holidays.toggle-status' => 'holidays.edit',
        'admin.staff-groups.toggle-status' => 'employeegroups.edit',
        'admin.staff-groups.employees.search' => 'employeegroups.view',
        'admin.schedules.dashboard' => 'scheduling.view',
        'admin.schedules.dashboard.editor' => 'scheduling.view',
        'admin.schedules.dashboard.editor.update' => 'scheduling.edit',
        'admin.schedules.bulk' => 'scheduling.create',
        'admin.schedules.bulk.groups' => 'scheduling.create',
        'admin.schedules.bulk.validate' => 'scheduling.create',
        'admin.schedules.bulk.store' => 'scheduling.create',
        'admin.schedules.modify' => 'scheduling.edit',
        'admin.schedules.modify.update' => 'scheduling.edit',
        'admin.schedules.staff-groups.search' => 'scheduling.view',
        'admin.schedules.staff-groups.template' => 'scheduling.view',
        'admin.schedules.validate-availability' => 'scheduling.create',
        'admin.schedules.finalize' => 'scheduling.edit',
        'admin.schedules.history' => 'scheduling.view',
        'admin.schedule-changes.preview' => 'scheduling-changes.create',
        'admin.zones.map' => 'zones.map-view',
        'admin.ubigeo.departments' => 'ubigeo.view',
        'admin.ubigeo.provinces' => 'ubigeo.view',
        'admin.ubigeo.districts' => 'ubigeo.view',
        'admin.vehicles.images.store' => 'vehicles.manage-images',
        'admin.vehicles.images.destroy' => 'vehicles.manage-images',
        'admin.users.permissions.edit' => 'users.manage',
        'admin.users.permissions.update' => 'users.manage',
        'admin.maintenances.schedules.index' => 'maintenances.view',
        'admin.maintenances.schedules.store' => 'maintenances.create',
        'admin.maintenances.schedules.update' => 'maintenances.edit',
        'admin.maintenances.schedules.destroy' => 'maintenances.delete',
        'admin.maintenance-schedules.days.index' => 'maintenances.view',
        'admin.maintenance-schedule-days.update' => 'maintenances.edit',
    ],
];
