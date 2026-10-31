<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_change_records', function (Blueprint $table) {
            $table->id();
            $table->string('change_type', 40);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('change_reason_id')->nullable()->constrained('change_reasons')->nullOnDelete();
            $table->string('reason_detail', 500)->nullable();
            $table->string('full_description', 1000)->nullable();
            $table->date('applied_start_date');
            $table->date('applied_end_date');
            $table->json('zone_ids')->nullable();
            $table->string('before_summary', 255)->nullable();
            $table->string('after_summary', 255)->nullable();
            $table->json('before_data')->nullable();
            $table->json('after_data')->nullable();
            $table->json('affected_schedule_ids')->nullable();
            $table->unsignedInteger('affected_count')->default(0);
            $table->timestamps();

            $table->index(['change_type', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_change_records');
    }
};
