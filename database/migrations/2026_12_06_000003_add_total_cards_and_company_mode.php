<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('hr_employee_mobile_lines') && !Schema::hasColumn('hr_employee_mobile_lines', 'category')) {
            Schema::table('hr_employee_mobile_lines', function (Blueprint $table) {
                $table->string('category', 20)->default('telecom')->after('employee_id')->index();
            });
        }

        if (Schema::hasTable('hr_telecom_bills') && !Schema::hasColumn('hr_telecom_bills', 'category')) {
            Schema::table('hr_telecom_bills', function (Blueprint $table) {
                $table->string('category', 20)->default('telecom')->after('employee_id')->index();
            });
        }

        if (Schema::hasTable('hr_payroll_items') && !Schema::hasColumn('hr_payroll_items', 'fuel_deduction')) {
            Schema::table('hr_payroll_items', function (Blueprint $table) {
                $table->decimal('fuel_deduction', 14, 2)->default(0)->after('telecom_deduction');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hr_payroll_items') && Schema::hasColumn('hr_payroll_items', 'fuel_deduction')) {
            Schema::table('hr_payroll_items', function (Blueprint $table) {
                $table->dropColumn('fuel_deduction');
            });
        }

        if (Schema::hasTable('hr_telecom_bills') && Schema::hasColumn('hr_telecom_bills', 'category')) {
            Schema::table('hr_telecom_bills', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }

        if (Schema::hasTable('hr_employee_mobile_lines') && Schema::hasColumn('hr_employee_mobile_lines', 'category')) {
            Schema::table('hr_employee_mobile_lines', function (Blueprint $table) {
                $table->dropColumn('category');
            });
        }
    }
};
