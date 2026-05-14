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
        Schema::create('pf_esi_filings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->enum('compliance_type', ['pf', 'esi', 'professional_tax']); // EPFO, ESIC, Professional Tax
            $table->string('establishment_code')->nullable(); // EPFO Establishment Code
            $table->string('tan_number')->nullable(); // Tax Deduction Account Number
            $table->date('period_start');
            $table->date('period_end');
            $table->integer('total_employees')->default(0);
            $table->integer('male_employees')->default(0);
            $table->integer('female_employees')->default(0);
            $table->integer('contract_employees')->default(0);
            $table->decimal('total_wages', 15, 2)->default(0);
            $table->decimal('basic_wages', 15, 2)->default(0);
            $table->decimal('allowances', 15, 2)->default(0);
            $table->decimal('employer_contribution', 12, 2)->default(0);
            $table->decimal('employee_contribution', 12, 2)->default(0);
            $table->decimal('total_contribution', 12, 2)->default(0);
            $table->decimal('administrative_charges', 10, 2)->default(0); // For PF only
            $table->decimal('edli_charges', 10, 2)->default(0); // For PF only
            $table->decimal('interest_amount', 10, 2)->default(0);
            $table->decimal('penalty_amount', 10, 2)->default(0);
            $table->decimal('total_payable_amount', 12, 2)->default(0);
            $table->enum('filing_status', ['draft', 'ready_for_filing', 'filed', 'verified', 'rejected'])->default('draft');
            $table->date('due_date');
            $table->timestamp('filed_at')->nullable();
            $table->string('filing_reference')->nullable(); // TRRN for PF, Receipt for ESI
            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();
            $table->string('challan_number')->nullable();
            $table->string('challan_cin')->nullable(); // Challan Identification Number
            $table->date('challan_date')->nullable();
            $table->string('bank_reference_number')->nullable();
            $table->enum('payment_mode', ['online', 'challan', 'credit'])->default('online');
            $table->text('notes')->nullable();
            $table->string('excel_file_path')->nullable();
            $table->timestamp('excel_generated_at')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->json('filing_data')->nullable(); // Store complete filing data as JSON
            $table->decimal('minimum_wages_compliance', 5, 2)->nullable(); // % compliance with min wages
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'compliance_type', 'period_start'], 'pf_esi_filing_company_type_period_idx');
            $table->index(['filing_status', 'due_date'], 'pf_esi_filing_status_due_idx');
            $table->index(['establishment_code'], 'pf_esi_filing_establishment_idx');
            $table->index(['filing_reference'], 'pf_esi_filing_reference_idx');
            $table->index(['compliance_type', 'filing_status'], 'pf_esi_type_status_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pf_esi_filings');
    }
};
