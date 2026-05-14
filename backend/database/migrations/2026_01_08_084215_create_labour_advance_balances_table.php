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
        Schema::create('labour_advance_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->foreignId('labour_id')->constrained()->onDelete('cascade');
            $table->date('balance_month'); // Month for which balance is tracked
            $table->decimal('opening_balance', 12, 2)->default(0); // Balance brought forward from previous month
            $table->decimal('advance_taken', 12, 2)->default(0); // Total advance taken in this month
            $table->decimal('advance_repaid', 12, 2)->default(0); // Total advance repaid in this month
            $table->decimal('closing_balance', 12, 2)->default(0); // Balance carried forward to next month
            $table->json('advance_details')->nullable(); // Details of advances taken in this month
            $table->json('repayment_details')->nullable(); // Details of repayments made in this month
            $table->timestamps();

            // Ensure one balance record per labour per month per company
            $table->unique(['company_id', 'labour_id', 'balance_month'], 'unique_labour_advance_balance');
            $table->index(['company_id', 'balance_month']);
            $table->index(['labour_id', 'balance_month']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('labour_advance_balances');
    }
};
