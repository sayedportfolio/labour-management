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
        Schema::create('labour_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->decimal('advance_amount', 12, 2);
            $table->decimal('installment_amount', 12, 2)->nullable(); // Monthly deduction amount
            $table->integer('total_installments')->nullable(); // Total number of installments
            $table->integer('remaining_installments')->nullable(); // Remaining installments
            $table->decimal('remaining_balance', 12, 2)->nullable(); // Remaining amount to be deducted
            $table->date('advance_date');
            $table->date('start_deduction_date')->nullable(); // When to start deducting
            $table->enum('status', ['pending', 'approved', 'active', 'completed', 'cancelled'])->default('pending');
            $table->text('purpose')->nullable(); // Reason for advance
            $table->text('notes')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['company_id', 'status']);
            $table->index(['labour_id', 'status']);
            $table->index(['status', 'advance_date']);
            $table->index(['start_deduction_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('labour_advances');
    }
};
