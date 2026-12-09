<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('treasury_options', function (Blueprint $table) {
            $table->id();
            $table->string('category', 50)->index();
            $table->string('label', 150);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['category', 'label']);
        });

        Schema::create('treasury_sheets', function (Blueprint $table) {
            $table->id();
            $table->string('title', 150);
            $table->decimal('opening_balance', 15, 2)->default(0);
            $table->string('currency', 20)->default('EGP');
            $table->string('status', 20)->default('open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('treasury_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
            $table->date('entry_date')->index();
            $table->string('sector', 150);
            $table->string('management', 150);
            $table->string('department', 150);
            $table->string('responsible_name', 150);
            $table->string('executor_name', 150);
            $table->string('receiver_name', 150);
            $table->string('document_number', 150)->nullable();
            $table->decimal('incoming_amount', 15, 2)->default(0);
            $table->decimal('outgoing_amount', 15, 2)->default(0);
            $table->foreignId('nubar_party_id')->nullable()->constrained('treasury_options')->nullOnDelete();
            $table->string('nubar_party_label', 150);
            $table->foreignId('client_party_id')->nullable()->constrained('treasury_options')->nullOnDelete();
            $table->string('client_party_label', 150);
            $table->foreignId('account_name_id')->nullable()->constrained('treasury_options')->nullOnDelete();
            $table->string('account_name_label', 150);
            $table->foreignId('payment_method_id')->nullable()->constrained('treasury_options')->nullOnDelete();
            $table->string('payment_method_label', 150);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('treasury_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('treasury_line_id')->constrained('treasury_lines')->cascadeOnDelete();
            $table->string('kind', 30)->index();
            $table->string('original_name');
            $table->string('path');
            $table->string('mime_type')->nullable();
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->foreignId('uploaded_by')->constrained('users');
            $table->timestamps();
        });

        DB::table('treasury_sheets')->insert([
            'title' => 'اليومية العامة للخزنة',
            'opening_balance' => 0,
            'currency' => 'EGP',
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('treasury_attachments');
        Schema::dropIfExists('treasury_lines');
        Schema::dropIfExists('treasury_sheets');
        Schema::dropIfExists('treasury_options');
    }
};
