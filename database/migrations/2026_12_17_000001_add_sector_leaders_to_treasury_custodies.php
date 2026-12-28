<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('treasury_sector_leaders')) {
            Schema::create('treasury_sector_leaders', function (Blueprint $table) {
                $table->id();
                $table->string('sector_name', 150)->unique();
                $table->foreignId('head_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('head_name', 150)->nullable();
                $table->json('manager_user_ids')->nullable();
                $table->json('managers')->nullable();
                $table->string('notes', 250)->nullable();
                $table->timestamps();
            });
        }

        Schema::table('treasury_sheets', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_sheets', 'sector')) {
                $table->string('sector', 150)->nullable()->after('custodian_user_id')->index();
            }
            if (!Schema::hasColumn('treasury_sheets', 'sector_head_user_id')) {
                $table->foreignId('sector_head_user_id')->nullable()->after('sector')
                    ->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('treasury_sheets', 'sector_head_name')) {
                $table->string('sector_head_name', 150)->nullable()->after('sector_head_user_id');
            }
            if (!Schema::hasColumn('treasury_sheets', 'sector_manager_user_ids')) {
                $table->json('sector_manager_user_ids')->nullable()->after('sector_head_name');
            }
            if (!Schema::hasColumn('treasury_sheets', 'sector_managers')) {
                $table->json('sector_managers')->nullable()->after('sector_manager_user_ids');
            }
        });

        Schema::table('treasury_custodies', function (Blueprint $table) {
            if (!Schema::hasColumn('treasury_custodies', 'sector')) {
                $table->string('sector', 150)->nullable()->after('holder_name')->index();
            }
            if (!Schema::hasColumn('treasury_custodies', 'sector_head_user_id')) {
                $table->foreignId('sector_head_user_id')->nullable()->after('sector')
                    ->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('treasury_custodies', 'sector_head_name')) {
                $table->string('sector_head_name', 150)->nullable()->after('sector_head_user_id')->index();
            }
            if (!Schema::hasColumn('treasury_custodies', 'sector_manager_user_ids')) {
                $table->json('sector_manager_user_ids')->nullable()->after('sector_head_name');
            }
            if (!Schema::hasColumn('treasury_custodies', 'sector_managers')) {
                $table->json('sector_managers')->nullable()->after('sector_manager_user_ids');
            }
            if (!Schema::hasColumn('treasury_custodies', 'routed_through_sector')) {
                $table->boolean('routed_through_sector')->default(false)->after('sector_managers')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('treasury_custodies', function (Blueprint $table) {
            if (Schema::hasColumn('treasury_custodies', 'sector_head_user_id')) {
                $table->dropConstrainedForeignId('sector_head_user_id');
            }
            foreach (['sector', 'sector_head_name', 'sector_manager_user_ids', 'sector_managers', 'routed_through_sector'] as $col) {
                if (Schema::hasColumn('treasury_custodies', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('treasury_sheets', function (Blueprint $table) {
            if (Schema::hasColumn('treasury_sheets', 'sector_head_user_id')) {
                $table->dropConstrainedForeignId('sector_head_user_id');
            }
            foreach (['sector', 'sector_head_name', 'sector_manager_user_ids', 'sector_managers'] as $col) {
                if (Schema::hasColumn('treasury_sheets', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::dropIfExists('treasury_sector_leaders');
    }
};
