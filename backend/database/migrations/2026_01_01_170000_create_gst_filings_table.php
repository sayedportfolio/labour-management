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
        Schema::create('gst_filings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('gst_number')->nullable();
            $table->string('gst_return_type')->nullable(); // GSTR-1, GSTR-3B, GSTR-4, GSTR-9, GSTR-9C
            $table->string('hsn_sac_code')->nullable();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_turnover', 15, 2)->default(0);
            $table->decimal('taxable_turnover', 15, 2)->default(0);
            $table->decimal('cgst_amount', 12, 2)->default(0);
            $table->decimal('sgst_amount', 12, 2)->default(0);
            $table->decimal('igst_amount', 12, 2)->default(0);
            $table->decimal('cess_amount', 12, 2)->default(0);
            $table->decimal('total_tax_amount', 12, 2)->default(0);
            $table->decimal('interest_amount', 12, 2)->default(0);
            $table->decimal('penalty_amount', 12, 2)->default(0);
            $table->decimal('total_payable_amount', 12, 2)->default(0);
            $table->enum('filing_status', ['draft', 'ready_for_filing', 'filed', 'verified', 'rejected'])->default('draft');
            $table->date('due_date');
            $table->timestamp('filed_at')->nullable();
            $table->string('filing_reference')->nullable(); // ARN (Application Reference Number)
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
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'gst_return_type', 'period_start'], 'gst_filing_company_type_period_idx');
            $table->index(['filing_status', 'due_date'], 'gst_filing_status_due_idx');
            $table->index(['gst_number'], 'gst_filing_gst_number_idx');
            $table->index(['filing_reference'], 'gst_filing_reference_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gst_filings');
    }
};
