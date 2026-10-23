<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedules', function (Blueprint $table) {
            $table->id();
            $table->uuid('batch_uuid')->nullable()->index();
            $table->date('schedule_date');
            $table->string('status', 20)->default('Programado');
            $table->foreignId('staff_group_id')->nullable()->constrained('staff_groups')->nullOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('zone_id')->constrained('zones')->restrictOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->restrictOnDelete();
            $table->foreignId('driver_employee_id')->constrained('employees')->restrictOnDelete();
            $table->json('weekdays_snapshot')->nullable();
            $table->text('observations')->nullable();
            $table->timestamps();

            $table->index(['schedule_date', 'status']);
            $table->index(['zone_id', 'shift_id']);
        });

        Schema::create('schedule_helper', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['schedule_id', 'employee_id']);
        });

        Schema::create('schedule_change_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('schedule_id')->constrained('schedules')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40);
            $table->text('description')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_change_logs');
        Schema::dropIfExists('schedule_helper');
        Schema::dropIfExists('schedules');
    }
};
