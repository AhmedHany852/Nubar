<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $targets = [
            'folders'          => ['col' => 'name_en', 'after' => 'name', 'len' => 255],
            'stored_files'     => ['col' => 'name_en', 'after' => 'name', 'len' => 255],
            'groups'           => ['col' => 'name_en', 'after' => 'name', 'len' => 255],
            'icons'            => ['col' => 'name_en', 'after' => 'name', 'len' => 100],
            'treasury_sheets'  => ['col' => 'title_en', 'after' => 'title', 'len' => 150],
            'treasury_options' => ['col' => 'label_en', 'after' => 'label', 'len' => 150],
        ];

        foreach ($targets as $tableName => $meta) {
            if (Schema::hasTable($tableName) && !Schema::hasColumn($tableName, $meta['col'])) {
                Schema::table($tableName, function (Blueprint $table) use ($meta) {
                    $table->string($meta['col'], $meta['len'])->nullable()->after($meta['after']);
                });
            }
        }
    }

    public function down(): void
    {
        $targets = [
            'folders'          => 'name_en',
            'stored_files'     => 'name_en',
            'groups'           => 'name_en',
            'icons'            => 'name_en',
            'treasury_sheets'  => 'title_en',
            'treasury_options' => 'label_en',
        ];

        foreach ($targets as $tableName => $col) {
            if (Schema::hasTable($tableName) && Schema::hasColumn($tableName, $col)) {
                Schema::table($tableName, function (Blueprint $table) use ($col) {
                    $table->dropColumn($col);
                });
            }
        }
    }
};
