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
        Schema::table('proposals', function (Blueprint $table) {
            // Decision D5: set when an academic-period correction breaches
            // the new period's budget cap and is saved with a special reason.
            $table->boolean('needs_budget_adjustment')->default(false)->after('semester');
            $table->string('budget_adjustment_reason')->nullable()->after('needs_budget_adjustment');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn(['needs_budget_adjustment', 'budget_adjustment_reason']);
        });
    }
};
