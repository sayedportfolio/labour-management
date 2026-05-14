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
        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->date('attendance_date');
            $table->time('check_in_time')->nullable();
            $table->time('check_out_time')->nullable();
            $table->decimal('working_hours', 5, 2)->nullable(); // Total hours worked
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->enum('status', ['present', 'absent', 'half_day', 'late', 'early_leave'])->default('present');
            $table->text('notes')->nullable();
            $table->string('marked_by_type')->default('manual'); // manual, biometric, gps
            $table->foreignId('marked_by')->nullable()->constrained('users')->onDelete('set null');
            $table->json('location_data')->nullable(); // GPS coordinates if available
            $table->boolean('is_verified')->default(false);
            $table->timestamps();
            $table->softDeletes();

            // Ensure one attendance record per labour per day per company
            $table->unique(['company_id', 'labour_id', 'attendance_date']);
            $table->index(['company_id', 'attendance_date']);
            $table->index(['labour_id', 'attendance_date']);
            $table->index(['status', 'attendance_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('attendances');
    }
};
