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
        Schema::create('e_e_g_analysisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysis_id')->nullable()
                    ->constrained('analyses')->cascadeOnUpdate()
                    ->cascadeOnDelete();
            $table->foreignId('eeg_id')->nullable()
                    ->constrained('e_e_g_s')->cascadeOnUpdate()
                    ->cascadeOnDelete();
            $table->string('lastanalysiserror')->nullable();            
            $table->enum('analysisstate',["Available","Error","Not","Computed","Not Computed"])->default("Not Computed");            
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
        Schema::dropIfExists('e_e_g_analysisis');
    }
};
