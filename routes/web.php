<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\admin\AttendanceController;
use App\Http\Controllers\admin\BrandController;
use App\Http\Controllers\admin\BrandModelController;
use App\Http\Controllers\admin\ColorController;
use App\Http\Controllers\admin\ContractController;
use App\Http\Controllers\admin\EmployeeController;
use App\Http\Controllers\admin\EmployeeTypeController;
use App\Http\Controllers\admin\HolidayController;
use App\Http\Controllers\admin\ShiftController;
use App\Http\Controllers\admin\ChangeReasonController;
use App\Http\Controllers\admin\ScheduleChangeController;
use App\Http\Controllers\admin\ScheduleController;
use App\Http\Controllers\admin\ScheduleDashboardController;
use App\Http\Controllers\admin\ScheduleBulkController;
use App\Http\Controllers\admin\ScheduleModificationController;
use App\Http\Controllers\admin\StaffGroupController;
use App\Http\Controllers\admin\UbigeoController;
use App\Http\Controllers\admin\VacationRequestController;
use App\Http\Controllers\admin\VehicleController;
use App\Http\Controllers\admin\VehicleTypeController;
use App\Http\Controllers\admin\SessionPermissionController;
use App\Http\Controllers\admin\SessionSidebarController;
use App\Http\Controllers\admin\UserController;
use App\Http\Controllers\admin\UserPermissionController;
use App\Http\Controllers\admin\ZoneController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin');

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return redirect('/admin');
    })->name('dashboard');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->prefix('admin')->middleware(['rsu.permission', 'admin.no_cache'])->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
    Route::get('session/permissions', SessionPermissionController::class)->name('admin.session.permissions');
    Route::get('session/sidebar', SessionSidebarController::class)->name('admin.session.sidebar');
    Route::resource('brands', BrandController::class)->names('admin.brands');
    Route::resource('brandmodels', BrandModelController::class)->names('admin.brandmodels');
    Route::resource('vehicletypes', VehicleTypeController::class)->names('admin.vehicletypes');
    Route::resource('colors', ColorController::class)->names('admin.colors')->except(['show']);
    Route::post('vehicles/{vehicle}/images', [VehicleController::class, 'storeImages'])->name('admin.vehicles.images.store');
    Route::delete('vehicles/{vehicle}/images/{image}', [VehicleController::class, 'destroyImage'])->name('admin.vehicles.images.destroy');
    Route::resource('vehicles', VehicleController::class)->names('admin.vehicles');
    Route::resource('employeetypes', EmployeeTypeController::class)->names('admin.employeetypes');
    Route::patch('employees/{employee}/status', [EmployeeController::class, 'changeStatus'])->name('admin.employees.status');
    Route::resource('employees', EmployeeController::class)->names('admin.employees');
    Route::resource('contracts', ContractController::class)->names('admin.contracts');
    Route::get('attendances/kiosk', [AttendanceController::class, 'kiosk'])->name('admin.attendances.kiosk');
    Route::post('attendances/kiosk', [AttendanceController::class, 'processKiosk'])->name('admin.attendances.kiosk.process');
    Route::resource('attendances', AttendanceController::class)->names('admin.attendances');
    Route::patch('vacations/{vacation}/approve', [VacationRequestController::class, 'approve'])->name('admin.vacations.approve');
    Route::patch('vacations/{vacation}/reject', [VacationRequestController::class, 'reject'])->name('admin.vacations.reject');
    Route::resource('vacations', VacationRequestController::class)->names('admin.vacations')->except(['show']);
    Route::resource('shifts', ShiftController::class)->names('admin.shifts')->except(['show']);
    Route::get('schedules/dashboard', [ScheduleDashboardController::class, 'index'])->name('admin.schedules.dashboard');
    Route::get('schedules/dashboard/{schedule}/editor', [ScheduleDashboardController::class, 'editor'])->name('admin.schedules.dashboard.editor');
    Route::put('schedules/dashboard/{schedule}/editor', [ScheduleDashboardController::class, 'updateEditor'])->name('admin.schedules.dashboard.editor.update');
    Route::get('schedules/bulk', [ScheduleBulkController::class, 'index'])->name('admin.schedules.bulk');
    Route::get('schedules/bulk/groups', [ScheduleBulkController::class, 'groups'])->name('admin.schedules.bulk.groups');
    Route::post('schedules/bulk/validate', [ScheduleBulkController::class, 'validateBulk'])->name('admin.schedules.bulk.validate');
    Route::post('schedules/bulk', [ScheduleBulkController::class, 'store'])->name('admin.schedules.bulk.store');
    Route::get('schedules/{schedule}/modify', [ScheduleModificationController::class, 'edit'])->name('admin.schedules.modify');
    Route::put('schedules/{schedule}/modify', [ScheduleModificationController::class, 'update'])->name('admin.schedules.modify.update');
    Route::get('schedules/staff-groups/search', [ScheduleController::class, 'searchStaffGroups'])->name('admin.schedules.staff-groups.search');
    Route::get('schedules/staff-groups/{staff_group}/template', [ScheduleController::class, 'staffGroupTemplate'])->name('admin.schedules.staff-groups.template');
    Route::post('schedules/validate-availability', [ScheduleController::class, 'validateAvailability'])->name('admin.schedules.validate-availability');
    Route::patch('schedules/{schedule}/finalize', [ScheduleController::class, 'finalize'])->name('admin.schedules.finalize');
    Route::get('schedules/{schedule}/history', [ScheduleController::class, 'history'])->name('admin.schedules.history');
    Route::resource('schedules', ScheduleController::class)->names('admin.schedules');
    Route::resource('change-reasons', ChangeReasonController::class)->names('admin.change-reasons')->except(['show']);
    Route::get('schedule-changes/create', [ScheduleChangeController::class, 'create'])->name('admin.schedule-changes.create');
    Route::post('schedule-changes/preview', [ScheduleChangeController::class, 'preview'])->name('admin.schedule-changes.preview');
    Route::resource('schedule-changes', ScheduleChangeController::class)->names('admin.schedule-changes')->only(['index', 'store', 'show', 'destroy']);
    Route::get('staff-groups/employees/search', [StaffGroupController::class, 'searchEmployees'])->name('admin.staff-groups.employees.search');
    Route::patch('staff-groups/{staff_group}/status', [StaffGroupController::class, 'toggleStatus'])->name('admin.staff-groups.toggle-status');
    Route::resource('staff-groups', StaffGroupController::class)->names('admin.staff-groups');
    Route::post('holidays/load-peru', [HolidayController::class, 'loadPeru'])->name('admin.holidays.load-peru');
    Route::patch('holidays/{holiday}/status', [HolidayController::class, 'toggleStatus'])->name('admin.holidays.toggle-status');
    Route::resource('holidays', HolidayController::class)->names('admin.holidays')->except(['show']);
    Route::get('zones/map', [ZoneController::class, 'mapOverview'])->name('admin.zones.map');
    Route::get('ubigeo/departments', [UbigeoController::class, 'departments'])->name('admin.ubigeo.departments');
    Route::get('ubigeo/departments/{department}/provinces', [UbigeoController::class, 'provinces'])->name('admin.ubigeo.provinces');
    Route::get('ubigeo/provinces/{province}/districts', [UbigeoController::class, 'districts'])->name('admin.ubigeo.districts');
    Route::resource('zones', ZoneController::class)->names('admin.zones');
    Route::get('users', [UserController::class, 'index'])->name('admin.users.index');
    Route::get('users/data', [UserController::class, 'data'])->name('admin.users.data');
    Route::post('users', [UserController::class, 'store'])->name('admin.users.store');
    Route::get('users/{id}/edit', [UserController::class, 'edit'])->name('admin.users.edit');
    Route::post('users/{id}', [UserController::class, 'update'])->name('admin.users.update');
    Route::delete('users/{id}', [UserController::class, 'destroy'])->name('admin.users.destroy');
    Route::get('users/{id}/permissions', [UserPermissionController::class, 'edit'])->name('admin.users.permissions.edit');
    Route::post('users/{id}/permissions', [UserPermissionController::class, 'update'])->name('admin.users.permissions.update');

    // Nivel 1: Mantenimientos programados
    Route::get('maintenances', [\App\Http\Controllers\admin\MaintenanceController::class, 'index'])->name('admin.maintenances.index');
    Route::post('maintenances', [\App\Http\Controllers\admin\MaintenanceController::class, 'store'])->name('admin.maintenances.store');
    Route::put('maintenances/{maintenance}', [\App\Http\Controllers\admin\MaintenanceController::class, 'update'])->name('admin.maintenances.update');
    Route::delete('maintenances/{maintenance}', [\App\Http\Controllers\admin\MaintenanceController::class, 'destroy'])->name('admin.maintenances.destroy');

    // Nivel 2: Horarios por mantenimiento
    Route::get('maintenances/{maintenance}/schedules', [\App\Http\Controllers\admin\MaintenanceScheduleController::class, 'index'])->name('admin.maintenances.schedules.index');
    Route::post('maintenances/{maintenance}/schedules', [\App\Http\Controllers\admin\MaintenanceScheduleController::class, 'store'])->name('admin.maintenances.schedules.store');
    Route::put('maintenances/{maintenance}/schedules/{schedule}', [\App\Http\Controllers\admin\MaintenanceScheduleController::class, 'update'])->name('admin.maintenances.schedules.update');
    Route::delete('maintenances/{maintenance}/schedules/{schedule}', [\App\Http\Controllers\admin\MaintenanceScheduleController::class, 'destroy'])->name('admin.maintenances.schedules.destroy');

    // Nivel 3: Días generados por horario
    Route::get('maintenance-schedules/{schedule}/days', [\App\Http\Controllers\admin\MaintenanceScheduleDayController::class, 'index'])->name('admin.maintenance-schedules.days.index');
    Route::post('maintenance-schedule-days/{day}', [\App\Http\Controllers\admin\MaintenanceScheduleDayController::class, 'update'])->name('admin.maintenance-schedule-days.update');
});
