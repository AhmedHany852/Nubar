<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('stored_files', function (Blueprint $table) {
            if (!Schema::hasColumn('stored_files', 'normalized_name')) {
                $table->text('normalized_name')->nullable()->after('name');
            }
            if (!Schema::hasColumn('stored_files', 'normalized_content')) {
                $table->longText('normalized_content')->nullable()->after('content_text');
            }
            if (!Schema::hasColumn('stored_files', 'page_texts')) {
                $table->longText('page_texts')->nullable()->after('normalized_content');
            }
        });
    }

    public function down(): void
    {
        Schema::table('stored_files', function (Blueprint $table) {
            $cols = array_filter(['normalized_name', 'normalized_content', 'page_texts'], fn ($c) => Schema::hasColumn('stored_files', $c));
            if ($cols) {
                $table->dropColumn($cols);
            }
        });
    }
};
