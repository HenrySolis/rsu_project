<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('surnames')->nullable()->after('name');
            $table->string('dni', 15)->nullable()->after('surnames');
            $table->date('birth_date')->nullable()->after('dni');
            $table->string('phone', 20)->nullable()->after('email');
            $table->string('address')->nullable()->after('phone');
            $table->boolean('status')->default(1)->after('profile_photo_path'); // 1: Activo, 0: Inactivo
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['surnames', 'dni', 'birth_date', 'phone', 'address', 'status']);
        });
    }
};