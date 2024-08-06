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
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_id')->nullable()
                        ->constrained('analysis_requests')->cascadeOnUpdate()
                        ->cascadeOnDelete();  
            $table->enum('state',['Empty']);
            $table->foreignId('createdby')->nullable()
                        ->constrained('users')->cascadeOnUpdate()
                        ->cascadeOnDelete();
            $table->foreignId('lastupdatedby')->nullable()
                        ->constrained('users')->cascadeOnUpdate()
                        ->cascadeOnDelete();            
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
        Schema::dropIfExists('analyses');
    }
};
