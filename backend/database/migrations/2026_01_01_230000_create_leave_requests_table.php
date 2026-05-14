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
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->string('leave_type'); // casual_leave, sick_leave, maternity_leave, emergency_leave, etc.
            $table->date('start_date');
            $table->date('end_date');
            $table->integer('total_days');
            $table->text('reason');
            $table->string('contact_number')->nullable();
            $table->string('emergency_contact')->nullable();
            $table->enum('status', ['pending', 'approved', 'rejected', 'cancelled'])->default('pending');
            $table->text('admin_notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('rejected_at')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->boolean('is_paid_leave')->default(true);
            $table->decimal('leave_balance_deducted', 5, 2)->default(0); // Days deducted from balance
            $table->decimal('unpaid_leave_days', 5, 2)->default(0); // Unpaid leave days
            $table->date('resumption_date')->nullable(); // Actual date labour resumed work
            $table->text('resumption_notes')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status', 'start_date']);
            $table->index(['labour_id', 'status']);
            $table->index(['leave_type', 'status']);
            $table->index(['start_date', 'end_date']);
            $table->unique(['labour_id', 'start_date', 'end_date'], 'unique_leave_request_dates');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
