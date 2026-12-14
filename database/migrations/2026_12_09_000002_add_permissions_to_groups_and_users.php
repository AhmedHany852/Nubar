<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('groups') && !Schema::hasColumn('groups', 'permissions')) {
            Schema::table('groups', function (Blueprint $table) {
                $table->json('permissions')->nullable()->after('description');
            });
        }

        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'permissions')) {
            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_tasks') ? 'can_access_tasks' : 'can_access_treasury';
                $table->json('permissions')->nullable()->after($after);
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('groups') && Schema::hasColumn('groups', 'permissions')) {
            Schema::table('groups', function (Blueprint $table) {
                $table->dropColumn('permissions');
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'permissions')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('permissions');
            });
        }
    }
};
