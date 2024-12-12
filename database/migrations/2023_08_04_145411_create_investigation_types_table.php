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
        Schema::create('investigation_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('createdby')
                        ->constrained('users')->cascadeOnUpdate()
                        ->nullOnDelete();
            $table->foreignId('lastupdatedby')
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
        Schema::dropIfExists('investigation_types');
    }
};
