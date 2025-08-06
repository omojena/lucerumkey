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
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('two_factor_enabled')->default(false);
            $table->string('two_factor_method')->default('email'); // 'email' or 'totp'
            $table->text('two_factor_secret')->nullable(); // Para TOTP
            $table->timestamp('two_factor_verified_at')->nullable();
            $table->string('two_factor_recovery_codes')->nullable(); // Códigos de recuperación
            $table->timestamp('two_factor_setup_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_enabled',
                'two_factor_method',
                'two_factor_secret',
                'two_factor_verified_at',
                'two_factor_recovery_codes',
                'two_factor_setup_at'
            ]);
        });
    }
};
