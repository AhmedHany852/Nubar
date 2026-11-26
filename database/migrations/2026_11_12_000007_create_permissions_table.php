<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();
            $table->morphs('permissible');          // folder | file
            $table->morphs('grantee');              // user | group
            $table->string('level', 10)->default('view');   // view | edit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(
                ['permissible_type', 'permissible_id', 'grantee_type', 'grantee_id'],
                'permissions_unique_grant'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
