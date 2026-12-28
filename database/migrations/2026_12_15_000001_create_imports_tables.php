<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'can_access_imports')) {
            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_tasks')
                    ? 'can_access_tasks'
                    : (Schema::hasColumn('users', 'can_access_crm') ? 'can_access_crm' : 'can_access_treasury');
                $table->boolean('can_access_imports')->default(false)->after($after);
            });
        }

        if (!Schema::hasTable('import_suppliers')) {
            Schema::create('import_suppliers', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 180);
                $table->string('name_en', 180)->nullable();
                $table->string('country', 100)->nullable()->index();
                $table->string('currency', 12)->default('USD');
                $table->string('contact_person', 160)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 160)->nullable();
                $table->string('website', 180)->nullable();
                $table->string('address', 255)->nullable();
                $table->text('bank_details')->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('import_shipments')) {
            Schema::create('import_shipments', function (Blueprint $table) {
                $table->id();
                $table->string('shipment_code', 40)->unique();
                $table->string('title', 220);
                $table->foreignId('supplier_id')->nullable()->constrained('import_suppliers')->nullOnDelete();
                $table->foreignId('folder_id')->nullable()->constrained('folders')->nullOnDelete();
                $table->string('stage', 40)->default('contracted')->index();
                $table->string('shipping_mode', 20)->default('sea')->index();
                $table->string('incoterm', 20)->nullable()->default('CIF');
                $table->string('origin_country', 100)->nullable();
                $table->string('origin_port', 120)->nullable();
                $table->string('destination_port', 120)->nullable();
                $table->string('shipping_line', 140)->nullable();
                $table->string('bl_number', 100)->nullable()->index();
                $table->string('container_number', 100)->nullable()->index();
                $table->string('container_type', 60)->nullable();
                $table->string('customs_declaration_no', 100)->nullable()->index();
                $table->string('acid_number', 60)->nullable()->index();
                $table->string('customs_broker', 140)->nullable();
                $table->string('currency', 12)->default('USD');
                $table->decimal('exchange_rate', 14, 4)->default(1);
                $table->decimal('goods_amount_fx', 14, 2)->default(0);
                $table->decimal('freight_amount_local', 14, 2)->default(0);
                $table->decimal('insurance_amount_local', 14, 2)->default(0);
                $table->decimal('customs_duty_amount', 14, 2)->default(0);
                $table->decimal('clearance_fees_amount', 14, 2)->default(0);
                $table->decimal('inland_transport_amount', 14, 2)->default(0);
                $table->decimal('other_costs_amount', 14, 2)->default(0);
                $table->decimal('landed_cost_local', 16, 2)->default(0);
                $table->date('order_date')->nullable();
                $table->date('etd_date')->nullable();
                $table->date('expected_arrival_date')->nullable()->index();
                $table->date('actual_arrival_date')->nullable();
                $table->date('customs_release_date')->nullable();
                $table->date('received_date')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('import_shipment_items')) {
            Schema::create('import_shipment_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('import_shipments')->cascadeOnDelete();
                $table->string('item_name', 200);
                $table->string('sku', 80)->nullable();
                $table->string('hs_code', 60)->nullable();
                $table->decimal('quantity', 14, 3)->default(1);
                $table->string('unit', 40)->default('Unit');
                $table->decimal('unit_price_fx', 14, 4)->default(0);
                $table->decimal('total_fx', 14, 2)->default(0);
                $table->decimal('weight_kg', 12, 2)->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('import_shipment_costs')) {
            Schema::create('import_shipment_costs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('import_shipments')->cascadeOnDelete();
                $table->string('cost_type', 40)->default('other')->index();
                $table->string('description', 220);
                $table->date('cost_date')->index();
                $table->string('currency', 12)->default('EGP');
                $table->decimal('amount_fx', 14, 2)->default(0);
                $table->decimal('exchange_rate', 14, 4)->default(1);
                $table->decimal('amount_local', 14, 2)->default(0);
                $table->foreignId('treasury_sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
                $table->foreignId('treasury_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('import_shipment_attachments')) {
            Schema::create('import_shipment_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('shipment_id')->constrained('import_shipments')->cascadeOnDelete();
                $table->string('kind', 40)->default('other')->index();
                $table->string('original_name', 255);
                $table->string('path', 255);
                $table->string('mime_type', 120)->nullable();
                $table->string('extension', 20)->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->string('notes', 255)->nullable();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('import_shipment_attachments');
        Schema::dropIfExists('import_shipment_costs');
        Schema::dropIfExists('import_shipment_items');
        Schema::dropIfExists('import_shipments');
        Schema::dropIfExists('import_suppliers');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'can_access_imports')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('can_access_imports');
            });
        }
    }
};
