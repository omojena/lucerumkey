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
                Schema::create('subjects', function (Blueprint $table) {
                        $table->id();
                        $table->string('uid');                
                        $table->foreignId('study_id') 
                                ->constrained('studies')->cascadeOnUpdate()
                                ->cascadeOnDelete();
                        $table->foreignId('species_id')
                                ->constrained('species')->cascadeOnUpdate()
                                ->restrictOnDelete();
                        $table->foreignId('strain_id')
                                ->constrained('strains')->cascadeOnUpdate()
                                ->restrictOnDelete();
                        $table->integer('geneticmodtype');
                        $table->foreignId('group_id')
                                ->constrained('groups')->cascadeOnUpdate()
                                ->cascadeOnDelete();
                        $table->enum('sex',["M","F","O"]); 
                        $table->integer('age')->nullable();
                        $table->enum('ageunit',["Y","M","W","D"])->nullable()->default("Y");
                        $table->dateTime('dob')->nullable();
                        $table->float('acclimationlength')->nullable();
                        $table->enum('acclimationlengthUnit',["W","D"])->nullable()->default("W");
                        $table->text('clinicalstatus')->nullable();
                        $table->boolean('active')->default(false);
                        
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
        Schema::dropIfExists('subjects');
        }
};
