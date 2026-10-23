<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('holidays', function (Blueprint $table) {
            $table->id();
            $table->date('holiday_date')->unique();
            $table->string('description', 200);
            $table->string('status', 20)->default('Activo');
            $table->string('source', 30)->default('manual');
            $table->timestamps();

            $table->index(['holiday_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('holidays');
    }
};
