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
        Schema::create('subject_analyses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('analysis_id')->nullable()
                        ->constrained('analyses')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->foreignId('study_id')->nullable()
                        ->constrained('studies')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()
                        ->constrained('subjects')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->foreignId('eeg_id')->nullable()
                        ->constrained('e_e_g_s')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->integer('studyversion');         
                $table->boolean('invalid')->default('false');
                $table->string('filepath');
                $table->foreignId('createdby')->default(3)
                        ->constrained('users')->cascadeOnUpdate()
                        ->onDelete('set default');
                $table->foreignId('lastupdatedby')->default(3)
                        ->constrained('users')->cascadeOnUpdate()
                        ->OnDelete('set default');   
                $table->foreignId('ownercompany')->nullable()
                        ->constrained('companies')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->boolean('is_deleted')->default('false');        
                $table->timestamps();
                $table->timestamp('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subject_analyses');
    }
};
