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
        Schema::create('studies', function (Blueprint $table) {
                $table->id(); 
                $table->string('type_id')->nullable();
                $table->foreignId('config_id')->nullable()
                        ->constrained('study_configs')->cascadeOnUpdate() 
                        ->cascadeOnDelete();                        
                $table->foreignId('design_id')->nullable()
                        ->constrained('study_designs')->cascadeOnUpdate() 
                        ->cascadeOnDelete();
                $table->foreignId('analysis_type_id')->nullable()
                        ->constrained('analysis_types')->cascadeOnUpdate() 
                        ->cascadeOnDelete();
                $table->string('name'); 
                $table->string('uid')->nullable();
                $table->integer('version')->default(0);
                $table->enum('state',["Verification required","Design completed","Data entered","Analysis requested",
                                        "Verified","Analysis in progress","Analysis completed",'Draft'])->default('Draft');
                $table->string('datacollectionf')->nullable();
                $table->boolean('locked')->default(false);
                $table->foreignId('lockedby')->nullable()
                        ->constrained('users')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->timestamp('lockedmoment')->nullable();
                $table->boolean('valid')->default(true);
                $table->string('batchfileaddress')->nullable();
                $table->foreignId('ownercompany')->nullable()
                        ->constrained('companies')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->foreignId('createdby')->nullable()
                        ->constrained('users')->cascadeOnUpdate()
                        ->nullOnDelete();
                $table->foreignId('lastupdatedby')->nullable()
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
Schema::dropIfExists('studies');
}
};
