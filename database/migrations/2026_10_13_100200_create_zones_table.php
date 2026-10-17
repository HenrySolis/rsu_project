<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('zones', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('department', 80);
            $table->string('province', 80);
            $table->string('district', 80);
            $table->text('description')->nullable();
            $table->decimal('average_waste', 10, 2)->default(0); // kg
            $table->string('status', 20)->default('Activo');
            $table->json('coordinates')->nullable(); // [[lat,lng], ...]
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
