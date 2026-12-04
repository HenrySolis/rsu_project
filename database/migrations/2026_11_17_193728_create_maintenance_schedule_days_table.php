<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maintenance_schedule_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('maintenance_schedule_id')->constrained('maintenance_schedules')->onDelete('cascade');
            $table->date('scheduled_date');
            $table->text('observation')->nullable();
            $table->string('image_path', 255)->nullable();
            $table->enum('status', ['PENDIENTE', 'REALIZADO', 'NO_REALIZADO'])->default('PENDIENTE');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maintenance_schedule_days');
    }
};