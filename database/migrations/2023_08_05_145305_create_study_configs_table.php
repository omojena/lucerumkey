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
        Schema::create('study_configs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_id')->nullable()
                    ->constrained('study_configs')->cascadeOnUpdate() 
                    ->cascadeOnDelete();
            $table->foreignId('investigationtype_id')->nullable()
                    ->constrained('investigation_types')->cascadeOnUpdate() 
                    ->cascadeOnDelete();
            $table->json('extraconfig')->nullable();
            $table->foreignId('createdby')
                        ->constrained('users')->cascadeOnUpdate()
                        ->nullOnDelete();
            $table->foreignId('lastupdatedby')
                    ->constrained('users')->cascadeOnUpdate()
                    ->nullOnDelete();
            $table->foreignId('ownercompany')
                ->constrained('users')->cascadeOnUpdate()
                ->nullOnDelete();
            $table->boolean('is_deleted')->default(false);
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('study_configs');
    }
};
