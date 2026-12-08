<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->string('billing_type', 20)->default('one_time')->after('assignment_mode');
            $table->string('billing_cycle', 20)->nullable()->after('billing_type');
            $table->string('managed_by', 30)->default('finance')->after('billing_cycle');
            $table->index(['billing_type', 'managed_by', 'is_active'], 'fee_types_billing_manager_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('fee_types', function (Blueprint $table) {
            $table->dropIndex('fee_types_billing_manager_active_idx');
            $table->dropColumn(['billing_type', 'billing_cycle', 'managed_by']);
        });
    }
};
