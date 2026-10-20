<?php

namespace Tests\Feature;

use App\Models\Contract;
use App\Models\Employee;
use App\Models\EmployeeType;
use App\Models\User;
use App\Models\VacationRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VacationRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_active_named_or_permanent_staff_can_request_vacation(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $employee = $this->createEmployeeWithContract('Eventual');

        $this->post(route('admin.vacations.store'), $this->vacationData($employee))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('employee_id');

        $this->assertDatabaseCount('vacation_requests', 0);
    }

    public function test_pending_or_approved_date_ranges_cannot_overlap(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $employee = $this->createEmployeeWithContract('Permanente');
        $this->get(route('admin.vacations.index'))->assertOk();
        $this->get(route('admin.vacations.create'))->assertOk();
        $data = $this->vacationData($employee);

        $this->post(route('admin.vacations.store'), $data)->assertOk();
        $vacation = VacationRequest::firstOrFail();
        $this->get(route('admin.vacations.edit', $vacation))->assertOk();
        $this->post(route('admin.vacations.store'), array_merge($data, [
            'start_date' => '2026-11-05',
            'end_date' => '2026-11-12',
        ]))->assertUnprocessable()->assertJsonValidationErrors('start_date');

        $this->assertDatabaseCount('vacation_requests', 1);
    }

    public function test_approval_deducts_balance_and_rejection_does_not(): void
    {
        $this->actingAs(User::factory()->create());
        $this->withHeader('Accept', 'application/json');
        $employee = $this->createEmployeeWithContract('Nombrado');
        $data = $this->vacationData($employee);

        $this->post(route('admin.vacations.store'), $data)->assertOk();
        $approved = VacationRequest::firstOrFail();
        $this->patch(route('admin.vacations.approve', $approved))->assertOk();
        $this->assertDatabaseHas('vacation_requests', ['id' => $approved->id, 'status' => 'Aprobada']);

        $rejectedData = $this->vacationData($employee, [
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-05',
        ]);
        $this->post(route('admin.vacations.store'), $rejectedData)->assertOk();
        $rejected = VacationRequest::where('status', 'Pendiente')->firstOrFail();
        $this->patch(route('admin.vacations.reject', $rejected))->assertOk();

        $this->get(route('admin.vacations.index', ['year' => 2026]), ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertOk()
            ->assertJsonPath('data.0.available_days', VacationRequest::ANNUAL_DAYS - $data['days_requested']);

        $this->assertDatabaseHas('vacation_requests', ['id' => $rejected->id, 'status' => 'Rechazada']);
    }

    private function createEmployeeWithContract(string $contractType): Employee
    {
        $employeeType = EmployeeType::create(['name' => 'Conductor']);
        $employee = Employee::create([
            'employee_type_id' => $employeeType->id,
            'dni' => '12345678',
            'names' => 'Ana',
            'last_names' => 'Pérez',
            'birth_date' => '1990-01-01',
            'email' => 'ana@example.com',
            'password' => 'hashed-password',
            'address' => 'Chiclayo',
            'status' => 'Activo',
        ]);

        Contract::create([
            'employee_id' => $employee->id,
            'type' => $contractType,
            'start_date' => '2026-01-01',
            'end_date' => $contractType === 'Eventual' ? '2026-12-31' : null,
            'salary' => 1500,
            'is_active' => true,
        ]);

        return $employee;
    }

    private function vacationData(Employee $employee, array $overrides = []): array
    {
        return array_merge([
            'employee_id' => $employee->id,
            'days_requested' => 5,
            'start_date' => '2026-11-01',
            'end_date' => '2026-11-05',
            'notes' => 'Solicitud de prueba',
        ], $overrides);
    }
}
