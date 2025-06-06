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
        Schema::create('dose_configs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('study_id')->nullable()
                        ->constrained('studies')->cascadeOnUpdate() 
                        ->cascadeOnDelete();    
                $table->foreignId('study_config_id')->nullable()
                        ->constrained('study_configs')->cascadeOnUpdate() 
                        ->cascadeOnDelete();    
                $table->foreignId('general_species_id')->nullable()
                        ->constrained('species')->cascadeOnUpdate() 
                        ->cascadeOnDelete();
                $table->foreignId('general_strain_id')->nullable() 
                        ->constrained('strains')->cascadeOnUpdate() 
                        ->cascadeOnDelete();
                $table->date('studyinitiationdate')->default(now()->toDateString());
                //$table->float('age');
               // $table->enum('ageunit',["Y","M","W","D"])->nullable();
                $table->enum('eeguploadtype',["Granular","Batch","None"])->nullable();
                $table->date('agedeterminationdate')->nullable();
                $table->boolean('isagedateactive')->default(true);
                $table->foreignId('ownercompany')->nullable()
                        ->constrained('companies')->cascadeOnUpdate()
                        ->cascadeOnDelete();
                $table->foreignId('createdby')->default(3)
                        ->constrained('users')->cascadeOnUpdate()
                        ->onDelete('set default');
                $table->foreignId('lastupdatedby')->default(3)
                        ->constrained('users')->cascadeOnUpdate()
                        ->OnDelete('set default');   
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
        Schema::dropIfExists('dose_configs');
        }
};
