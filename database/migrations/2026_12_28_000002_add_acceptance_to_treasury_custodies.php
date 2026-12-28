<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('treasury_custodies')) {
            return;
        }

        Schema::table('treasury_custodies', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_custodies', 'acceptance_status')) {
                $table->string('acceptance_status', 20)->default('pending')->after('status')->index();
            }
            if (!Schema::hasColumn('treasury_custodies', 'accepted_by')) {
                $table->foreignId('accepted_by')->nullable()->after('acceptance_status')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('treasury_custodies', 'accepted_at')) {
                $table->timestamp('accepted_at')->nullable()->after('accepted_by');
            }
            if (!Schema::hasColumn('treasury_custodies', 'rejected_by')) {
                $table->foreignId('rejected_by')->nullable()->after('accepted_at')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('treasury_custodies', 'rejected_at')) {
                $table->timestamp('rejected_at')->nullable()->after('rejected_by');
            }
            if (!Schema::hasColumn('treasury_custodies', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable()->after('rejected_at');
            }
        });

        // Mark all pre-existing historical custodies as already accepted
        DB::table('treasury_custodies')
            ->whereNull('accepted_at')
            ->whereNull('rejected_at')
            ->update([
                'acceptance_status' => 'accepted',
                'accepted_at'       => DB::raw('COALESCE(created_at, CURRENT_TIMESTAMP)'),
            ]);
    }

    public function down(): void
    {
        if (!Schema::hasTable('treasury_custodies')) {
            return;
        }

        Schema::table('treasury_custodies', function (Blueprint $table) {
            if (Schema::hasColumn('treasury_custodies', 'rejected_by')) {
                $table->dropConstrainedForeignId('rejected_by');
            }
            if (Schema::hasColumn('treasury_custodies', 'accepted_by')) {
                $table->dropConstrainedForeignId('accepted_by');
            }
            foreach (['acceptance_status', 'accepted_at', 'rejected_at', 'rejection_reason'] as $col) {
                if (Schema::hasColumn('treasury_custodies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
