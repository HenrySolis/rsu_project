<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('driver_employee_id')->constrained('employees')->restrictOnDelete();
            $table->json('weekdays');
            $table->string('status', 20)->default('Activo');
            $table->timestamps();
        });

        Schema::create('staff_group_helper', function (Blueprint $table) {
            $table->id();
            $table->foreignId('staff_group_id')->constrained('staff_groups')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['staff_group_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_group_helper');
        Schema::dropIfExists('staff_groups');
    }
};
