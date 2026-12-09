<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('hr_advances')) {
            Schema::table('hr_advances', function (Blueprint $table) {
                if (!Schema::hasColumn('hr_advances', 'total_cost')) {
                    $table->decimal('total_cost', 14, 2)->default(0)->after('amount');
                }
                if (!Schema::hasColumn('hr_advances', 'company_share')) {
                    $table->decimal('company_share', 14, 2)->default(0)->after('total_cost');
                }
                if (!Schema::hasColumn('hr_advances', 'deduction_mode')) {
                    $table->string('deduction_mode', 20)->default('full')->after('company_share');
                }
                if (!Schema::hasColumn('hr_advances', 'split_value')) {
                    $table->decimal('split_value', 14, 2)->default(0)->after('deduction_mode');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hr_advances')) {
            Schema::table('hr_advances', function (Blueprint $table) {
                foreach (['total_cost', 'company_share', 'deduction_mode', 'split_value'] as $col) {
                    if (Schema::hasColumn('hr_advances', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
