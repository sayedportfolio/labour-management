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
        Schema::table('labours', function (Blueprint $table) {
            $table->foreignId('current_employer_id')->nullable()->constrained('companies')->onDelete('set null')->after('daily_wage_rate');
            $table->index('current_employer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('labours', function (Blueprint $table) {
            $table->dropForeign(['current_employer_id']);
            $table->dropColumn('current_employer_id');
        });
    }
};
