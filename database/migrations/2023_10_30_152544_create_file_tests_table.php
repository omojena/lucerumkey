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
        Schema::create('file_tests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('eeg_id')->constrained('e_e_g_s')
                    ->cascadeOnUpdate()->cascadeOnDelete();
            $table->string('file');
            $table->string('path');
            $table->float('filesize')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('file_tests');
    }
};
