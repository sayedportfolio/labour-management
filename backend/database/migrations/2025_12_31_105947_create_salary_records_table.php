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
        Schema::create('salary_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->date('salary_month'); // Month for which salary is calculated
            $table->integer('total_working_days');
            $table->integer('present_days');
            $table->integer('absent_days');
            $table->decimal('working_hours', 8, 2); // Total hours worked
            $table->decimal('overtime_hours', 8, 2)->default(0);
            $table->decimal('basic_salary', 12, 2);
            $table->decimal('overtime_amount', 12, 2)->default(0);
            $table->decimal('conveyance_allowance', 12, 2)->default(0);
            $table->decimal('hra', 12, 2)->default(0); // House Rent Allowance
            $table->decimal('other_allowances', 12, 2)->default(0);
            $table->decimal('gross_salary', 12, 2);
            $table->decimal('pf_employee_contribution', 12, 2)->default(0);
            $table->decimal('esi_employee_contribution', 12, 2)->default(0);
            $table->decimal('professional_tax', 12, 2)->default(0);
            $table->decimal('income_tax', 12, 2)->default(0);
            $table->decimal('other_deductions', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2);
            $table->decimal('net_salary', 12, 2);
            $table->string('transaction_id')->nullable(); // Transaction ID for payment reference
            $table->enum('status', ['pending', 'approved', 'paid', 'cancelled'])->default('pending');
            $table->text('notes')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('paid_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            // Ensure one salary record per labour per month per company
            $table->unique(['company_id', 'labour_id', 'salary_month']);
            $table->index(['company_id', 'salary_month', 'status']);
            $table->index(['labour_id', 'salary_month']);
            $table->index(['status', 'salary_month']);
            $table->index(['transaction_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_records');
    }
};
