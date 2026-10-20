<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ubigeo_departments', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50);
            $table->string('code', 2)->unique();
            $table->timestamps();
        });

        Schema::create('ubigeo_provinces', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 4)->unique();
            $table->foreignId('department_id')->constrained('ubigeo_departments')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['department_id', 'name']);
        });

        Schema::create('ubigeo_districts', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 6)->unique();
            $table->foreignId('province_id')->constrained('ubigeo_provinces')->cascadeOnDelete();
            $table->foreignId('department_id')->constrained('ubigeo_departments')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['province_id', 'name']);
        });

        Schema::table('zones', function (Blueprint $table) {
            $table->foreignId('ubigeo_district_id')
                ->nullable()
                ->after('district')
                ->constrained('ubigeo_districts')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('zones', function (Blueprint $table) {
            $table->dropConstrainedForeignId('ubigeo_district_id');
        });

        Schema::dropIfExists('ubigeo_districts');
        Schema::dropIfExists('ubigeo_provinces');
        Schema::dropIfExists('ubigeo_departments');
    }
};
