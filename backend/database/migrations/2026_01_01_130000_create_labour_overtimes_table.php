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
        Schema::create('labour_overtimes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->foreignId('attendance_id')->nullable()->constrained()->onDelete('cascade'); // Link to attendance record
            $table->date('overtime_date');
            $table->decimal('overtime_hours', 5, 2); // Hours worked overtime
            $table->decimal('hourly_rate', 10, 2); // Overtime hourly rate
            $table->decimal('overtime_amount', 12, 2); // Total overtime payment
            $table->decimal('overtime_multiplier', 3, 2)->default(1.5); // 1.5x, 2x, etc.
            $table->enum('overtime_type', ['regular', 'holiday', 'weekend', 'night_shift'])->default('regular');
            $table->text('description')->nullable(); // What work was done
            $table->enum('status', ['pending', 'approved', 'paid', 'rejected'])->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('paid_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Removed unique constraint since attendance_id can be null
            $table->index(['company_id', 'status', 'overtime_date']);
            $table->index(['labour_id', 'status']);
            $table->index(['overtime_date', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('labour_overtimes');
    }
};
