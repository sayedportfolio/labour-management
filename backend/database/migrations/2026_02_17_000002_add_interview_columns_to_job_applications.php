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
        Schema::table('job_applications', function (Blueprint $table) {
            // Only add columns if they don't exist (for MySQL production)
            if (!Schema::hasColumn('job_applications', 'interview_date')) {
                $table->date('interview_date')->nullable()->after('status');
            }
            if (!Schema::hasColumn('job_applications', 'interview_time')) {
                $table->string('interview_time')->nullable()->after('interview_date');
            }
            if (!Schema::hasColumn('job_applications', 'interview_location')) {
                $table->string('interview_location')->nullable()->after('interview_time');
            }
            if (!Schema::hasColumn('job_applications', 'interview_notes')) {
                $table->text('interview_notes')->nullable()->after('interview_location');
            }
            if (!Schema::hasColumn('job_applications', 'interviewcheduled_by')) {
                $table->unsignedBigInteger('interviewcheduled_by')->nullable()->after('interview_notes');
            }
            if (!Schema::hasColumn('job_applications', 'interview_scheduled_at')) {
                $table->timestamp('interview_scheduled_at')->nullable()->after('interviewcheduled_by');
            }

            // Add approval/offer fields if they don't exist
            if (!Schema::hasColumn('job_applications', 'approved_by')) {
                $table->unsignedBigInteger('approved_by')->nullable()->after('interview_scheduled_at');
            }
            if (!Schema::hasColumn('job_applications', 'approved_at')) {
                $table->timestamp('approved_at')->nullable()->after('approved_by');
            }
            if (!Schema::hasColumn('job_applications', 'rejected_by')) {
                $table->unsignedBigInteger('rejected_by')->nullable()->after('approved_at');
            }
            if (!Schema::hasColumn('job_applications', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
            if (!Schema::hasColumn('job_applications', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('rejected_at');
            }

            // Add offer fields if they don't exist
            if (!Schema::hasColumn('job_applications', 'offer_salary')) {
                $table->decimal('offer_salary', 12, 2)->nullable()->after('rejection_reason');
            }
            if (!Schema::hasColumn('job_applications', 'offer_start_date')) {
                $table->date('offer_start_date')->nullable()->after('offer_salary');
            }
            if (!Schema::hasColumn('job_applications', 'offer_notes')) {
                $table->text('offer_notes')->nullable()->after('offer_start_date');
            }
            if (!Schema::hasColumn('job_applications', 'offer_extended_by')) {
                $table->unsignedBigInteger('offer_extended_by')->nullable()->after('offer_notes');
            }
            if (!Schema::hasColumn('job_applications', 'offer_extended_at')) {
                $table->timestamp('offer_extended_at')->nullable()->after('offer_extended_by');
            }

            // Add reviewed fields if they don't exist
            if (!Schema::hasColumn('job_applications', 'reviewed_by')) {
                $table->unsignedBigInteger('reviewed_by')->nullable()->after('offer_extended_at');
            }
            if (!Schema::hasColumn('job_applications', 'reviewed_at')) {
                $table->timestamp('reviewed_at')->nullable()->after('reviewed_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('job_applications', function (Blueprint $table) {
            $table->dropColumn([
                'interview_date',
                'interview_time',
                'interview_location',
                'interview_notes',
                'interviewcheduled_by',
                'interview_scheduled_at',
                'approved_by',
                'approved_at',
                'rejected_by',
                'rejected_at',
                'rejection_reason',
                'offer_salary',
                'offer_start_date',
                'offer_notes',
                'offer_extended_by',
                'offer_extended_at',
                'reviewed_by',
                'reviewed_at',
            ]);
        });
    }
};
