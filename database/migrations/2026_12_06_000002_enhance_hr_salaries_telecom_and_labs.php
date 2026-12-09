<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('hr_employees')) {
            Schema::table('hr_employees', function (Blueprint $table) {
                if (!Schema::hasColumn('hr_employees', 'insured_salary')) {
                    $table->decimal('insured_salary', 14, 2)->default(0)->after('basic_salary');
                }
                if (!Schema::hasColumn('hr_employees', 'company_social_insurance')) {
                    $table->decimal('company_social_insurance', 14, 2)->default(0)->after('social_insurance');
                }
            });
        }

        if (Schema::hasTable('hr_advances')) {
            Schema::table('hr_advances', function (Blueprint $table) {
                if (!Schema::hasColumn('hr_advances', 'partner_name')) {
                    $table->string('partner_name', 150)->nullable()->after('reason');
                }
                if (!Schema::hasColumn('hr_advances', 'reference_no')) {
                    $table->string('reference_no', 80)->nullable()->after('partner_name');
                }
                if (!Schema::hasColumn('hr_advances', 'installment_group')) {
                    $table->string('installment_group', 40)->nullable()->after('reference_no')->index();
                }
            });
        }

        if (!Schema::hasTable('hr_employee_mobile_lines')) {
            Schema::create('hr_employee_mobile_lines', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->string('mobile_number', 30)->unique();
                $table->string('carrier', 40)->default('etisalat');
                $table->string('deduction_mode', 20)->default('full');
                $table->decimal('plan_limit', 14, 2)->default(0);
                $table->boolean('is_active')->default(true)->index();
                $table->string('notes', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_telecom_bills')) {
            Schema::create('hr_telecom_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->foreignId('mobile_line_id')->nullable()->constrained('hr_employee_mobile_lines')->nullOnDelete();
                $table->string('mobile_number', 30)->index();
                $table->string('carrier', 40)->default('etisalat');
                $table->string('payroll_month', 7)->index();
                $table->date('bill_date');
                $table->string('invoice_number', 80)->nullable();
                $table->decimal('bill_amount', 14, 2);
                $table->decimal('company_share', 14, 2)->default(0);
                $table->decimal('employee_deduction', 14, 2);
                $table->string('status', 30)->default('approved')->index();
                $table->string('notes', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (Schema::hasTable('hr_payroll_items')) {
            Schema::table('hr_payroll_items', function (Blueprint $table) {
                if (!Schema::hasColumn('hr_payroll_items', 'insured_salary')) {
                    $table->decimal('insured_salary', 14, 2)->default(0)->after('basic_salary');
                }
                if (!Schema::hasColumn('hr_payroll_items', 'company_social_insurance')) {
                    $table->decimal('company_social_insurance', 14, 2)->default(0)->after('social_insurance');
                }
                if (!Schema::hasColumn('hr_payroll_items', 'telecom_deduction')) {
                    $table->decimal('telecom_deduction', 14, 2)->default(0)->after('advances_deduction');
                }
                if (!Schema::hasColumn('hr_payroll_items', 'lab_deduction')) {
                    $table->decimal('lab_deduction', 14, 2)->default(0)->after('telecom_deduction');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hr_payroll_items')) {
            Schema::table('hr_payroll_items', function (Blueprint $table) {
                foreach (['insured_salary', 'company_social_insurance', 'telecom_deduction', 'lab_deduction'] as $col) {
                    if (Schema::hasColumn('hr_payroll_items', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        Schema::dropIfExists('hr_telecom_bills');
        Schema::dropIfExists('hr_employee_mobile_lines');

        if (Schema::hasTable('hr_advances')) {
            Schema::table('hr_advances', function (Blueprint $table) {
                foreach (['partner_name', 'reference_no', 'installment_group'] as $col) {
                    if (Schema::hasColumn('hr_advances', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('hr_employees')) {
            Schema::table('hr_employees', function (Blueprint $table) {
                foreach (['insured_salary', 'company_social_insurance'] as $col) {
                    if (Schema::hasColumn('hr_employees', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
