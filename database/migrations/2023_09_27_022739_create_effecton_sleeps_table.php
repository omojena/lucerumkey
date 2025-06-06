<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

use function Laravel\Prompts\table;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('effecton_sleeps', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->foreignId('createdby')->default(3)
                    ->constrained('users')->cascadeOnUpdate()
                    ->onDelete('set default');
            $table->foreignId('lastupdatedby')->default(3)
                    ->constrained('users')->cascadeOnUpdate()
                    ->OnDelete('set default');   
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
        Schema::dropIfExists('effecton_sleeps');
    }
};
