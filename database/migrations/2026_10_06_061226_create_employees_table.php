<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            // Llave foránea con restricción de eliminación
            $table->foreignId('employee_type_id')->constrained('employee_types')->restrictOnDelete();
            
            $table->string('dni', 15)->unique();
            $table->string('license', 20)->nullable(); // Requisito explícito de la guía
            $table->string('names', 100);
            $table->string('last_names', 100);
            $table->date('birth_date');
            $table->string('phone', 20)->nullable();
            $table->string('email', 150)->unique();
            $table->string('password'); // Se encriptará antes de guardar
            $table->string('address', 255);
            $table->string('status', 20)->default('Activo');
            $table->string('photo')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};