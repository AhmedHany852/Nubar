<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('hr_telecom_bills') && !Schema::hasColumn('hr_telecom_bills', 'installment_group')) {
            Schema::table('hr_telecom_bills', function (Blueprint $table) {
                $table->string('installment_group', 40)->nullable()->after('invoice_number')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('hr_telecom_bills') && Schema::hasColumn('hr_telecom_bills', 'installment_group')) {
            Schema::table('hr_telecom_bills', function (Blueprint $table) {
                $table->dropIndex(['installment_group']);
                $table->dropColumn('installment_group');
            });
        }
    }
};
