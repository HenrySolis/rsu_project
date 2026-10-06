<?php

use App\Http\Controllers\admin\AdminController;
use App\Http\Controllers\admin\BrandController;
use App\Http\Controllers\admin\BrandModelController;
use App\Http\Controllers\admin\ColorController;
use App\Http\Controllers\admin\VehicleController;
use App\Http\Controllers\admin\VehicleTypeController;
use App\Http\Controllers\admin\EmployeeTypeController;
use App\Http\Controllers\admin\EmployeeController;
use App\Http\Controllers\admin\ContractController;
use App\Http\Controllers\admin\AttendanceController;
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
])->prefix('admin')->group(function () {
    Route::get('/', [AdminController::class, 'index'])->name('admin.index');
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
});