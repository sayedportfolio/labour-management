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
        Schema::create('salary_deductions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->onDelete('cascade');
            $table->string('name');
            $table->string('code')->unique();
            $table->enum('type', ['fixed', 'percentage', 'statutory'])->default('fixed'); // fixed, percentage, or statutory (PF, ESI)
            $table->decimal('amount', 10, 2)->nullable(); // for fixed type
            $table->decimal('percentage', 5, 2)->nullable(); // for percentage type
            $table->enum('statutory_type', ['pf', 'esi', 'professional_tax'])->nullable(); // for statutory type
            $table->text('description')->nullable();
            $table->boolean('is_mandatory')->default(false); // statutory deductions are mandatory
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'is_active']);
            $table->index(['company_id', 'code']);
            $table->index(['type', 'statutory_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_deductions');
    }
};
