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
            $table->string('name', 120)->unique();
            $table->string('department', 100);
            $table->string('province', 100);
            $table->string('district', 100);
            $table->text('description')->nullable();
            $table->decimal('average_waste', 12, 2);
            $table->string('status', 20)->default('Activo');
            $table->json('coordinates');
            $table->timestamps();

            $table->index(['department', 'province', 'district']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('zones');
    }
};
