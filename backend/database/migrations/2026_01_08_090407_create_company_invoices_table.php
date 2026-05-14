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
        Schema::create('company_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('invoice_number')->unique();
            $table->enum('invoice_type', ['salary', 'custom'])->default('custom'); // salary for automatic, custom for manual
            $table->string('reference_type')->nullable(); // e.g., 'salary_batch', 'custom_bill'
            $table->string('reference_id')->nullable(); // e.g., salary batch ID or custom bill ID
            $table->date('invoice_date');
            $table->date('due_date')->nullable();
            $table->string('billing_period')->nullable(); // e.g., '2026-01' for monthly salary bills
            $table->string('client_name')->nullable(); // For custom invoices
            $table->text('client_address')->nullable(); // For custom invoices
            $table->string('client_email')->nullable(); // For custom invoices
            $table->string('client_phone')->nullable(); // For custom invoices
            $table->string('client_gst')->nullable(); // For custom invoices
            $table->text('description')->nullable();
            $table->json('items')->nullable(); // Line items for custom invoices
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2);
            $table->string('currency', 3)->default('INR');
            $table->enum('status', ['draft', 'sent', 'paid', 'overdue', 'cancelled'])->default('draft');
            $table->text('notes')->nullable();
            $table->string('pdf_path')->nullable(); // Path to generated PDF file
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // Indexes for performance
            $table->index(['company_id', 'invoice_date']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'invoice_type']);
            $table->index(['invoice_number']);
            $table->index(['reference_type', 'reference_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('company_invoices');
    }
};
