<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('folders', 'module')) {
            Schema::table('folders', function (Blueprint $table) {
                $table->string('module', 50)->default('archive')->index()->after('parent_id');
            });
        }

        if (!Schema::hasColumn('stored_files', 'module')) {
            Schema::table('stored_files', function (Blueprint $table) {
                $table->string('module', 50)->default('archive')->index()->after('folder_id');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('folders', 'module')) {
            Schema::table('folders', function (Blueprint $table) {
                $table->dropIndex(['module']);
                $table->dropColumn('module');
            });
        }

        if (Schema::hasColumn('stored_files', 'module')) {
            Schema::table('stored_files', function (Blueprint $table) {
                $table->dropIndex(['module']);
                $table->dropColumn('module');
            });
        }
    }
};
