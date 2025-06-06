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
        Schema::create('e_e_g_s', function (Blueprint $table) {
                $table->id();
                $table->string('name')->nullable(); 
                $table->foreignId('subject_id')->nullable()
                        ->constrained('subjects')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->foreignId('study_id')->nullable() 
                        ->constrained('studies')->cascadeOnUpdate()
                        ->cascadeOnDelete();                
                $table->foreignId('experimentalcondition_id')->nullable()
                        ->constrained('experimental_conditions')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->string('filepath')->nullable();  
                $table->string('file')->nullable();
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
                $table->timestamps();
                $table->timestamp('deleted_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('e_e_g_s');
    }
};
