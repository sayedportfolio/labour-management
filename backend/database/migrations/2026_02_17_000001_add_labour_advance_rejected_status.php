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
        Schema::table('labour_advances', function (Blueprint $table) {
            // Add 'rejected' status to the enum
            $table->enum('status', [
                'pending',
                'approved',
                'active',
                'completed',
                'cancelled',
                'rejected'
            ])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('labour_advances', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'approved',
                'active',
                'completed',
                'cancelled'
            ])->default('pending')->change();
        });
    }
};
