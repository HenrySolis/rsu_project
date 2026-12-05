<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('schedule_change_logs', function (Blueprint $table) {
            $table->foreignId('change_reason_id')->nullable()->after('action')->constrained('change_reasons')->nullOnDelete();
            $table->string('reason_detail', 500)->nullable()->after('change_reason_id');
        });
    }

    public function down(): void
    {
        Schema::table('schedule_change_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('change_reason_id');
            $table->dropColumn('reason_detail');
        });
    }
};
