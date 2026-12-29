<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('treasury_lines', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_lines', 'routing')) {
                $table->string('routing', 150)->nullable()->after('entry_date')->index();
            }
            if (!Schema::hasColumn('treasury_lines', 'statement')) {
                $table->string('statement', 255)->nullable()->after('routing');
            }
            if (!Schema::hasColumn('treasury_lines', 'expense_item')) {
                $table->string('expense_item', 150)->nullable()->after('department')->index();
            }
            if (!Schema::hasColumn('treasury_lines', 'extra_details')) {
                $table->string('extra_details', 500)->nullable()->after('receiver_name');
            }
            if (!Schema::hasColumn('treasury_lines', 'approved_amount')) {
                $table->decimal('approved_amount', 15, 2)->default(0)->after('outgoing_amount');
            }
            if (!Schema::hasColumn('treasury_lines', 'unapproved_amount')) {
                $table->decimal('unapproved_amount', 15, 2)->default(0)->after('approved_amount');
            }
        });

        // Backfill approved/unapproved split amounts for existing outgoing lines
        if (Schema::hasColumn('treasury_lines', 'approved_amount') && Schema::hasColumn('treasury_lines', 'unapproved_amount')) {
            DB::table('treasury_lines')
                ->where('approved_amount', 0)
                ->where('unapproved_amount', 0)
                ->where(function ($q) {
                    $q->where('outgoing_amount', '>', 0)->orWhere('incoming_amount', '>', 0);
                })
                ->update([
                    'approved_amount' => DB::raw("CASE WHEN COALESCE(invoice_status, 'approved') = 'approved' THEN CASE WHEN outgoing_amount > 0 THEN outgoing_amount ELSE incoming_amount END ELSE 0 END"),
                    'unapproved_amount' => DB::raw("CASE WHEN COALESCE(invoice_status, 'approved') = 'unapproved' THEN CASE WHEN outgoing_amount > 0 THEN outgoing_amount ELSE incoming_amount END ELSE 0 END"),
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('treasury_lines', function (Blueprint $table) {
            foreach (['routing', 'statement', 'expense_item', 'extra_details', 'approved_amount', 'unapproved_amount'] as $col) {
                if (Schema::hasColumn('treasury_lines', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
