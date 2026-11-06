<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->foreignId('schedule_id')
                ->nullable()
                ->after('employee_id')
                ->constrained()
                ->nullOnDelete();
            $table->unique(['schedule_id', 'employee_id']);
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropUnique(['schedule_id', 'employee_id']);
            $table->dropConstrainedForeignId('schedule_id');
        });
    }
};
