<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('treasury_sheets', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_sheets', 'sheet_type')) {
                $table->string('sheet_type', 20)->default('main')->after('title_en')->index();
            }
            if (!Schema::hasColumn('treasury_sheets', 'parent_sheet_id')) {
                $table->foreignId('parent_sheet_id')->nullable()->after('sheet_type')
                    ->constrained('treasury_sheets')->nullOnDelete();
            }
            if (!Schema::hasColumn('treasury_sheets', 'custodian_user_id')) {
                $table->foreignId('custodian_user_id')->nullable()->after('parent_sheet_id')
                    ->constrained('users')->nullOnDelete();
            }
        });

        Schema::create('treasury_custodies', function (Blueprint $table) {
            $table->id();
            $table->string('custody_code', 40)->unique();
            $table->string('holder_type', 20)->index();
            $table->foreignId('source_sheet_id')->constrained('treasury_sheets')->cascadeOnDelete();
            $table->foreignId('target_sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained('hr_employees')->nullOnDelete();
            $table->foreignId('holder_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('holder_name', 150)->index();
            $table->date('issued_date')->index();
            $table->date('due_date')->nullable();
            $table->decimal('issued_amount', 15, 2);
            $table->decimal('settled_expenses_amount', 15, 2)->default(0);
            $table->decimal('returned_cash_amount', 15, 2)->default(0);
            $table->decimal('remaining_amount', 15, 2)->index();
            $table->string('status', 25)->default('open')->index();
            $table->string('purpose', 250)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('issue_source_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
            $table->foreignId('issue_target_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['holder_type', 'status'], 'treasury_custodies_type_status_idx');
            $table->index(['source_sheet_id', 'status'], 'treasury_custodies_source_status_idx');
        });

        Schema::create('treasury_custody_settlements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('custody_id')->constrained('treasury_custodies')->cascadeOnDelete();
            $table->date('settlement_date')->index();
            $table->string('settlement_type', 25)->index();
            $table->decimal('amount', 15, 2);
            $table->foreignId('target_sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
            $table->string('document_number', 150)->nullable();
            $table->string('description', 250)->nullable();
            $table->text('notes')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->foreignId('treasury_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
            $table->foreignId('counter_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
        });

        Schema::table('treasury_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_lines', 'custody_id')) {
                $table->foreignId('custody_id')->nullable()->after('sheet_id')
                    ->constrained('treasury_custodies')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('treasury_lines', function (Blueprint $table) {
            if (Schema::hasColumn('treasury_lines', 'custody_id')) {
                $table->dropConstrainedForeignId('custody_id');
            }
        });

        Schema::dropIfExists('treasury_custody_settlements');
        Schema::dropIfExists('treasury_custodies');

        Schema::table('treasury_sheets', function (Blueprint $table) {
            if (Schema::hasColumn('treasury_sheets', 'custodian_user_id')) {
                $table->dropConstrainedForeignId('custodian_user_id');
            }
            if (Schema::hasColumn('treasury_sheets', 'parent_sheet_id')) {
                $table->dropConstrainedForeignId('parent_sheet_id');
            }
            if (Schema::hasColumn('treasury_sheets', 'sheet_type')) {
                $table->dropColumn('sheet_type');
            }
        });
    }
};
