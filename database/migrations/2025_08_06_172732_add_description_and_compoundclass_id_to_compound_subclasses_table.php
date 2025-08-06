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
        Schema::table('compound_subclasses', function (Blueprint $table) {
            $table->text('description')->nullable()->after('name');
            $table->foreignId('compoundclass_id')->nullable()->after('description')
                    ->constrained('compound_classes')->cascadeOnUpdate()
                    ->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('compound_subclasses', function (Blueprint $table) {
            $table->dropForeign(['compoundclass_id']);
            $table->dropColumn(['description', 'compoundclass_id']);
        });
    }
};
