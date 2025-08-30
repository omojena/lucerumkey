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
        Schema::create('analysis_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('analysisid')->nullable()
                    ->constrained('analyses')->cascadeOnUpdate()
                    ->cascadeOnDelete();
            $table->enum('approvalstep',['Internal','Final']);
            $table->enum('status',['Pending','Approved','Rejected'])->default('Pending');
            $table->timestamp('approvaldate')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('approvedby')->nullable()
                    ->constrained('users')->cascadeOnUpdate()
                    ->nullOnDelete();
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
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('analysis_approvals');
    }
};
