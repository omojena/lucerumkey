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
        Schema::create('companies', function (Blueprint $table) {
            $table->id();
            $table->string('companyname'); 
            $table->string('uid')->nullable();
            $table->string('countryoforigin');
            $table->string('address')->nullable();
            $table->string('registeringcode');
            $table->timestamp('codecreationdate')->nullable();
            $table->timestamp('expirydate')->nullable();
            $table->foreignId('createdby');
            $table->foreignId('lastupdatedby');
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
        Schema::dropIfExists('companies');
    }
};
