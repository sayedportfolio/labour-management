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
        Schema::create('compliance_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('compliance_type'); // pf, esi, gst, professional_tax
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('total_wages', 12, 2)->default(0);
            $table->integer('total_employees')->default(0);
            $table->decimal('employer_contribution', 12, 2)->default(0);
            $table->decimal('employee_contribution', 12, 2)->default(0);
            $table->decimal('total_contribution', 12, 2)->default(0);
            $table->enum('status', ['pending', 'submitted', 'approved', 'rejected'])->default('pending');
            $table->date('due_date')->nullable();
            $table->date('submission_date')->nullable();
            $table->string('reference_number')->nullable(); // Challan/Return reference
            $table->text('notes')->nullable();
            $table->json('details')->nullable(); // Additional compliance-specific data
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'compliance_type', 'period_start'], 'compliance_company_type_period_idx');
            $table->index(['status', 'due_date'], 'compliance_status_due_idx');
            $table->unique(['company_id', 'compliance_type', 'period_start', 'period_end'], 'compliance_unique_record');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('compliance_records');
    }
};
