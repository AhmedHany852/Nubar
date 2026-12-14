<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('treasury_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_lines', 'invoice_status')) {
                $table->string('invoice_status', 25)->default('approved')->after('document_number')->index();
            }
            $table->index(['sector', 'invoice_status'], 'treasury_lines_sector_invoice_idx');
            $table->index(['sheet_id', 'invoice_status'], 'treasury_lines_sheet_invoice_idx');
        });
    }

    public function down(): void
    {
        Schema::table('treasury_lines', function (Blueprint $table) {
            $table->dropIndex('treasury_lines_sector_invoice_idx');
            $table->dropIndex('treasury_lines_sheet_invoice_idx');
            if (Schema::hasColumn('treasury_lines', 'invoice_status')) {
                $table->dropColumn('invoice_status');
            }
        });
    }
};
