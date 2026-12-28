<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('import_shipments')) {
            Schema::table('import_shipments', function (Blueprint $table) {
                if (!Schema::hasColumn('import_shipments', 'brand_name')) {
                    $table->string('brand_name', 120)->nullable()->after('title')->index();
                }
                if (!Schema::hasColumn('import_shipments', 'cargo_category')) {
                    $table->string('cargo_category', 40)->nullable()->after('brand_name')->index();
                }
            });
        }

        if (!Schema::hasTable('import_bank_documents')) {
            Schema::create('import_bank_documents', function (Blueprint $table) {
                $table->id();
                $table->string('doc_code', 40)->unique();
                $table->foreignId('shipment_id')->nullable()->constrained('import_shipments')->nullOnDelete();
                $table->foreignId('supplier_id')->nullable()->constrained('import_suppliers')->nullOnDelete();
                $table->string('doc_type', 40)->default('form4')->index();
                $table->string('payment_method', 30)->default('LC')->index();
                $table->string('status', 30)->default('draft')->index();
                $table->string('bank_name', 140);
                $table->string('branch_name', 120)->nullable();
                $table->string('reference_no', 100)->nullable()->index();
                $table->string('currency', 12)->default('EUR');
                $table->decimal('amount_fx', 14, 2)->default(0);
                $table->decimal('exchange_rate', 14, 4)->default(1);
                $table->decimal('amount_local', 16, 2)->default(0);
                $table->decimal('bank_fees_local', 14, 2)->default(0);
                $table->date('issue_date')->nullable()->index();
                $table->date('expiry_date')->nullable()->index();
                $table->date('settlement_date')->nullable();
                $table->string('file_name', 255)->nullable();
                $table->string('file_path', 255)->nullable();
                $table->string('file_mime', 120)->nullable();
                $table->unsignedBigInteger('file_size')->default(0);
                $table->foreignId('treasury_sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
                $table->foreignId('treasury_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('import_bank_documents');

        if (Schema::hasTable('import_shipments')) {
            Schema::table('import_shipments', function (Blueprint $table) {
                $cols = array_filter(['brand_name', 'cargo_category'], fn ($c) => Schema::hasColumn('import_shipments', $c));
                if ($cols) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
