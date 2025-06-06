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
        Schema::create('marker_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('study_id')->nullable()
                    ->constrained('studies')->cascadeOnUpdate()
                    ->cascadeOnDelete();
            $table->foreignId('eeg_id')->nullable()
                    ->constrained('e_e_g_s')->cascadeOnUpdate()
                    ->cascadeOnDelete();
            $table->string('file');
            $table->string('filepath')->nullable();
            $table->string('filetype')->nullable();
            $table->float('filesize')->nullable();
            $table->foreignId('createdby')->default(3)
                    ->constrained('users')->cascadeOnUpdate()
                    ->onDelete('set default');
            $table->foreignId('lastupdatedby')->default(3)
                    ->constrained('users')->cascadeOnUpdate()
                    ->OnDelete('set default');   
            $table->foreignId('ownercompany')->nullable()
                    ->constrained('companies')->cascadeOnUpdate()
                    ->cascadeOnDelete();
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
        Schema::dropIfExists('marker_files');
    }
};
