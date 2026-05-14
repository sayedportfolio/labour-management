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
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('role')->default('labour')->after('phone'); // super_admin, company, labour
            $table->boolean('is_active')->default(true)->after('role');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
            $table->timestamp('email_verification_token')->nullable()->after('last_login_at');
            $table->timestamp('password_reset_token')->nullable()->after('email_verification_token');
            $table->timestamp('deactivated_at')->nullable()->after('password_reset_token');

            $table->index(['role', 'is_active']);
            $table->index('phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['role', 'is_active']);
            $table->dropIndex(['phone']);
            $table->dropColumn([
                'phone',
                'role',
                'is_active',
                'last_login_at',
                'email_verification_token',
                'password_reset_token',
                'deactivated_at'
            ]);
        });
    }
};
