<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Schedule;
use App\Models\Vehicle;
use App\Models\Zone;

class AdminController extends Controller
{
    public function index()
    {
        $now = now()->timezone('America/Lima');
        $hour = $now->hour;

        $greeting = match (true) {
            $hour < 5 => 'Buenas noches',
            $hour < 12 => 'Buenos días',
            $hour < 19 => 'Buenas tardes',
            default => 'Buenas noches',
        };

        $userName = trim(strtok(auth()->user()->name ?? 'equipo', ' '));

        return view('admin.index', [
            'greeting' => $greeting,
            'today' => strtoupper($now->locale('es')->isoFormat('dddd D [de] MMMM')),
            'userName' => $userName,
            'heroBg' => asset('images/Fondo Bienvendia.png'),
            'stats' => $this->dashboardStats($now->toDateString()),
            'quickLinks' => $this->quickLinks(),
        ]);
    }

    private function dashboardStats(string $date): array
    {
        $stats = [];

        if (rsu_can('scheduling.view')) {
            $stats[] = [
                'icon' => 'bi-calendar2-check',
                'tone' => 'blue',
                'value' => Schedule::whereDate('schedule_date', $date)->count(),
                'title' => 'Programaciones de hoy',
                'desc' => 'Rutas planificadas para la fecha',
                'href' => route('admin.schedules.dashboard'),
            ];
        }

        if (rsu_can('employees.view')) {
            $stats[] = [
                'icon' => 'bi-person-badge',
                'tone' => 'violet',
                'value' => Employee::where('status', 'Activo')->count(),
                'title' => 'Personal activo',
                'desc' => 'Integrantes disponibles en el sistema',
                'href' => route('admin.employees.index'),
            ];
        }

        if (rsu_can('vehicles.view')) {
            $stats[] = [
                'icon' => 'bi-truck',
                'tone' => 'green',
                'value' => Vehicle::count(),
                'title' => 'Vehículos registrados',
                'desc' => 'Unidades de la flota municipal',
                'href' => route('admin.vehicles.index'),
            ];
        }

        if (rsu_can('zones.view')) {
            $stats[] = [
                'icon' => 'bi-geo-alt',
                'tone' => 'orange',
                'value' => Zone::where('status', 'Activo')->count(),
                'title' => 'Zonas activas',
                'desc' => 'Sectores disponibles para programar',
                'href' => route('admin.zones.index'),
            ];
        }

        return $stats;
    }

    private function quickLinks(): array
    {
        $links = [
            ['permission' => 'scheduling.view', 'icon' => 'bi-calendar2-check', 'tone' => 'blue', 'title' => 'Programación diaria', 'desc' => 'Consultar rutas y estado del servicio', 'href' => route('admin.schedules.dashboard')],
            ['permission' => 'scheduling.view', 'icon' => 'bi-calendar-week', 'tone' => 'blue', 'title' => 'Programaciones', 'desc' => 'Crear y administrar itinerarios', 'href' => route('admin.schedules.index')],
            ['permission' => 'scheduling-changes.view', 'icon' => 'bi-arrow-left-right', 'tone' => 'violet', 'title' => 'Cambios de programación', 'desc' => 'Consultar cambios y sus motivos', 'href' => route('admin.schedule-changes.index')],
            ['permission' => 'zones.view', 'icon' => 'bi-geo-alt', 'tone' => 'green', 'title' => 'Zonas de servicio', 'desc' => 'Sectores, ubicación y perímetros', 'href' => route('admin.zones.index')],
            ['permission' => 'vehicles.view', 'icon' => 'bi-truck', 'tone' => 'green', 'title' => 'Flota de vehículos', 'desc' => 'Unidades e imágenes de la flota', 'href' => route('admin.vehicles.index')],
            ['permission' => 'brands.view', 'icon' => 'bi-tags', 'tone' => 'blue', 'title' => 'Marcas', 'desc' => 'Fabricantes de los vehículos', 'href' => route('admin.brands.index')],
            ['permission' => 'brandmodels.view', 'icon' => 'bi-box-seam', 'tone' => 'violet', 'title' => 'Modelos', 'desc' => 'Modelos registrados por marca', 'href' => route('admin.brandmodels.index')],
            ['permission' => 'vehicletypes.view', 'icon' => 'bi-truck-flatbed', 'tone' => 'green', 'title' => 'Tipos de vehículo', 'desc' => 'Clasificación de unidades', 'href' => route('admin.vehicletypes.index')],
            ['permission' => 'colors.view', 'icon' => 'bi-palette', 'tone' => 'orange', 'title' => 'Colores', 'desc' => 'Colores disponibles para la flota', 'href' => route('admin.colors.index')],
            ['permission' => 'employees.view', 'icon' => 'bi-person-badge', 'tone' => 'violet', 'title' => 'Personal', 'desc' => 'Legajos y datos del equipo', 'href' => route('admin.employees.index')],
            ['permission' => 'contracts.view', 'icon' => 'bi-file-earmark-text', 'tone' => 'blue', 'title' => 'Contratos', 'desc' => 'Vigencia y disponibilidad laboral', 'href' => route('admin.contracts.index')],
            ['permission' => 'attendances.view', 'icon' => 'bi-person-check', 'tone' => 'green', 'title' => 'Asistencias', 'desc' => 'Registro y consulta de asistencia', 'href' => route('admin.attendances.index')],
            ['permission' => 'vacations.view', 'icon' => 'bi-calendar2-heart', 'tone' => 'orange', 'title' => 'Vacaciones', 'desc' => 'Solicitudes y aprobaciones', 'href' => route('admin.vacations.index')],
            ['permission' => 'employeetypes.view', 'icon' => 'bi-person-lines-fill', 'tone' => 'violet', 'title' => 'Tipos de personal', 'desc' => 'Roles y categorías laborales', 'href' => route('admin.employeetypes.index')],
            ['permission' => 'shifts.view', 'icon' => 'bi-clock', 'tone' => 'blue', 'title' => 'Turnos', 'desc' => 'Horarios para las rutas', 'href' => route('admin.shifts.index')],
            ['permission' => 'employeegroups.view', 'icon' => 'bi-people', 'tone' => 'green', 'title' => 'Grupos de personal', 'desc' => 'Cuadrillas para el servicio', 'href' => route('admin.staff-groups.index')],
            ['permission' => 'holidays.view', 'icon' => 'bi-calendar2-x', 'tone' => 'orange', 'title' => 'Feriados', 'desc' => 'Fechas no laborables del calendario', 'href' => route('admin.holidays.index')],
            ['permission' => 'users.view', 'icon' => 'bi-person-gear', 'tone' => 'violet', 'title' => 'Usuarios y permisos', 'desc' => 'Cuentas y accesos al sistema', 'href' => route('admin.users.index')],
        ];

        return array_values(array_filter(
            $links,
            fn (array $link) => rsu_can($link['permission'])
        ));
    }
}
