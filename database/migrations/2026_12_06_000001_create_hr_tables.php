<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'can_access_hr')) {
            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_home') ? 'can_access_home' : 'can_access_treasury';
                $table->boolean('can_access_hr')->default(false)->after($after);
            });
        }

        if (!Schema::hasTable('hr_departments')) {
            Schema::create('hr_departments', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('name_en', 150)->nullable();
                $table->string('code', 40)->nullable();
                $table->string('manager_name', 150)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_employees')) {
            Schema::create('hr_employees', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('department_id')->nullable()->constrained('hr_departments')->nullOnDelete();
                $table->string('employee_code', 50)->unique();
                $table->string('name', 180);
                $table->string('name_en', 180)->nullable();
                $table->string('national_id', 50)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 150)->nullable();
                $table->string('job_title', 150);
                $table->string('job_title_en', 150)->nullable();
                $table->date('hire_date');
                $table->string('contract_type', 30)->default('full_time');
                $table->string('status', 30)->default('active')->index();
                $table->decimal('basic_salary', 14, 2)->default(0);
                $table->decimal('housing_allowance', 14, 2)->default(0);
                $table->decimal('transport_allowance', 14, 2)->default(0);
                $table->decimal('other_allowance', 14, 2)->default(0);
                $table->decimal('social_insurance', 14, 2)->default(0);
                $table->decimal('income_tax', 14, 2)->default(0);
                $table->string('currency', 12)->default('EGP');
                $table->string('payment_method', 30)->default('bank');
                $table->string('bank_name', 120)->nullable();
                $table->string('bank_account', 120)->nullable();
                $table->unsignedInteger('annual_leave_balance')->default(21);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('hr_attendance_logs')) {
            Schema::create('hr_attendance_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->date('work_date')->index();
                $table->string('status', 30)->default('present')->index();
                $table->string('check_in', 10)->nullable();
                $table->string('check_out', 10)->nullable();
                $table->unsignedInteger('late_minutes')->default(0);
                $table->decimal('overtime_hours', 5, 2)->default(0);
                $table->string('notes', 255)->nullable();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();

                $table->unique(['employee_id', 'work_date']);
            });
        }

        if (!Schema::hasTable('hr_leave_requests')) {
            Schema::create('hr_leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->string('leave_type', 30)->default('annual');
                $table->date('start_date');
                $table->date('end_date');
                $table->unsignedInteger('days_count')->default(1);
                $table->text('reason')->nullable();
                $table->string('status', 30)->default('pending')->index();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_advances')) {
            Schema::create('hr_advances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->date('request_date');
                $table->string('payroll_month', 7)->index();
                $table->string('type', 30)->default('advance')->index();
                $table->decimal('amount', 14, 2);
                $table->string('reason', 255)->nullable();
                $table->string('status', 30)->default('approved')->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_payroll_runs')) {
            Schema::create('hr_payroll_runs', function (Blueprint $table) {
                $table->id();
                $table->string('payroll_month', 7)->unique();
                $table->string('title', 160);
                $table->string('title_en', 160)->nullable();
                $table->string('status', 30)->default('draft')->index();
                $table->unsignedInteger('employees_count')->default(0);
                $table->decimal('total_gross', 15, 2)->default(0);
                $table->decimal('total_deductions', 15, 2)->default(0);
                $table->decimal('total_net', 15, 2)->default(0);
                $table->string('currency', 12)->default('EGP');
                $table->foreignId('treasury_sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
                $table->foreignId('treasury_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('hr_payroll_items')) {
            Schema::create('hr_payroll_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payroll_run_id')->constrained('hr_payroll_runs')->cascadeOnDelete();
                $table->foreignId('employee_id')->constrained('hr_employees')->cascadeOnDelete();
                $table->decimal('basic_salary', 14, 2)->default(0);
                $table->decimal('allowances_total', 14, 2)->default(0);
                $table->decimal('overtime_amount', 14, 2)->default(0);
                $table->decimal('bonuses_amount', 14, 2)->default(0);
                $table->decimal('gross_salary', 14, 2)->default(0);
                $table->decimal('social_insurance', 14, 2)->default(0);
                $table->decimal('income_tax', 14, 2)->default(0);
                $table->unsignedInteger('absence_days')->default(0);
                $table->decimal('absence_deduction', 14, 2)->default(0);
                $table->unsignedInteger('late_minutes')->default(0);
                $table->decimal('late_deduction', 14, 2)->default(0);
                $table->decimal('advances_deduction', 14, 2)->default(0);
                $table->decimal('other_deductions', 14, 2)->default(0);
                $table->decimal('total_deductions', 14, 2)->default(0);
                $table->decimal('net_salary', 14, 2)->default(0);
                $table->string('payment_status', 30)->default('pending');
                $table->string('notes', 255)->nullable();
                $table->timestamps();

                $table->unique(['payroll_run_id', 'employee_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('hr_payroll_items');
        Schema::dropIfExists('hr_payroll_runs');
        Schema::dropIfExists('hr_advances');
        Schema::dropIfExists('hr_leave_requests');
        Schema::dropIfExists('hr_attendance_logs');
        Schema::dropIfExists('hr_employees');
        Schema::dropIfExists('hr_departments');

        if (Schema::hasColumn('users', 'can_access_hr')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('can_access_hr');
            });
        }
    }
};
