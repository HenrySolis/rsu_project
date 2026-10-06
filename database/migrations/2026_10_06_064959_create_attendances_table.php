<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->restrictOnDelete();
            
            $table->date('date');
            $table->time('time');
            $table->string('shift', 50)->nullable(); // Texto temporal hasta que se haga el CRUD de Turnos
            $table->enum('type', ['Entrada', 'Salida']);
            $table->enum('status', ['Presente', 'Ausente'])->default('Presente');
            $table->text('notes')->nullable();
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};