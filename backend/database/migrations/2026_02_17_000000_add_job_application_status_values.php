<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // First, update any existing 'reviewed' status to 'pending' to avoid constraint issues
        DB::table('job_applications')->where('status', 'reviewed')->update(['status' => 'pending']);

        // Update 'interviewed' to 'interview_scheduled' if needed
        DB::table('job_applications')->where('status', 'interviewed')->update(['status' => 'interview_scheduled']);

        // Update 'selected' to 'approved' if needed
        DB::table('job_applications')->where('status', 'selected')->update(['status' => 'approved']);

        // Modify the enum to include new statuses
        Schema::table('job_applications', function (Blueprint $table) {
            // Drop the existing enum column and recreate with new values
            $table->enum('status', [
                'pending',
                'reviewed',
                'shortlisted',
                'interview_scheduled',
                'interviewed',
                'approved',
                'offer_extended',
                'rejected',
                'withdrawn'
            ])->default('pending')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->enum('status', [
                'pending',
                'reviewed',
                'shortlisted',
                'interviewed',
                'selected',
                'rejected',
                'withdrawn'
            ])->default('pending')->change();
        });
    }
};
