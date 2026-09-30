<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50);
            $table->string('name', 100);
            $table->unsignedSmallInteger('year');
            $table->unsignedInteger('load_capacity')->default(0);
            $table->unsignedInteger('fuel_capacity')->default(0);
            $table->unsignedInteger('compact_capacity')->default(0);
            $table->unsignedInteger('occupant_capacity')->default(0);
            $table->text('description')->nullable();
            $table->foreignId('type_id')->constrained('vehicletypes');
            $table->foreignId('brand_id')->constrained('brands');
            $table->foreignId('model_id')->constrained('brandmodels');
            $table->foreignId('color_id')->constrained('colors');
            $table->timestamps();

            $table->unique('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vehicles');
    }
};
