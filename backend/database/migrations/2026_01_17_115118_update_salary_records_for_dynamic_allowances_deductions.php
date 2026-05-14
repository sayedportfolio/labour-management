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
        Schema::table('salary_records', function (Blueprint $table) {
            // Drop old hardcoded allowance columns
            $table->dropColumn([
                'overtime_amount',
                'conveyance_allowance',
                'hra',
                'other_allowances',
                'pf_employee_contribution',
                'esi_employee_contribution',
                'professional_tax',
                'income_tax',
                'other_deductions'
            ]);

            // Add new JSON columns for dynamic allowances and deductions
            $table->json('allowances')->nullable()->after('basic_salary'); // JSON array of applied allowances
            $table->json('deductions')->nullable()->after('allowances'); // JSON array of applied deductions

            // Update column names for consistency
            $table->renameColumn('notes', 'remarks');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('salary_records', function (Blueprint $table) {
            // Add back the dropped columns
            $table->decimal('overtime_amount', 12, 2)->default(0)->after('overtime_hours');
            $table->decimal('conveyance_allowance', 12, 2)->default(0)->after('basic_salary');
            $table->decimal('hra', 12, 2)->default(0)->after('conveyance_allowance');
            $table->decimal('other_allowances', 12, 2)->default(0)->after('hra');
            $table->decimal('pf_employee_contribution', 12, 2)->default(0)->after('gross_salary');
            $table->decimal('esi_employee_contribution', 12, 2)->default(0)->after('pf_employee_contribution');
            $table->decimal('professional_tax', 12, 2)->default(0)->after('esi_employee_contribution');
            $table->decimal('income_tax', 12, 2)->default(0)->after('professional_tax');
            $table->decimal('other_deductions', 12, 2)->default(0)->after('income_tax');

            // Drop the new JSON columns
            $table->dropColumn(['allowances', 'deductions']);

            // Rename column back
            $table->renameColumn('remarks', 'notes');
        });
    }
};
