<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (Schema::hasTable('users') && !Schema::hasColumn('users', 'can_access_crm')) {
            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_hr') ? 'can_access_hr' : 'can_access_treasury';
                $table->boolean('can_access_crm')->default(false)->after($after);
            });
        }

        if (!Schema::hasTable('crm_stages')) {
            Schema::create('crm_stages', function (Blueprint $table) {
                $table->id();
                $table->string('name', 100);
                $table->string('name_en', 100)->nullable();
                $table->string('slug', 60)->unique();
                $table->unsignedTinyInteger('probability')->default(20);
                $table->string('color', 30)->default('indigo');
                $table->unsignedInteger('sort_order')->default(1);
                $table->boolean('is_won')->default(false);
                $table->boolean('is_lost')->default(false);
                $table->unsignedSmallInteger('rotting_days')->default(14);
                $table->timestamps();
            });

            $now = now();
            DB::table('crm_stages')->insert([
                ['name' => 'فرصة جديدة', 'name_en' => 'New Opportunity', 'slug' => 'new', 'probability' => 15, 'color' => 'slate', 'sort_order' => 1, 'is_won' => false, 'is_lost' => false, 'rotting_days' => 10, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'تأهيل واكتشاف', 'name_en' => 'Qualification', 'slug' => 'qualified', 'probability' => 30, 'color' => 'sky', 'sort_order' => 2, 'is_won' => false, 'is_lost' => false, 'rotting_days' => 10, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'عرض سعر مرسل', 'name_en' => 'Proposal Sent', 'slug' => 'proposal', 'probability' => 55, 'color' => 'indigo', 'sort_order' => 3, 'is_won' => false, 'is_lost' => false, 'rotting_days' => 14, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'تفاوض وإغلاق', 'name_en' => 'Negotiation', 'slug' => 'negotiation', 'probability' => 80, 'color' => 'amber', 'sort_order' => 4, 'is_won' => false, 'is_lost' => false, 'rotting_days' => 10, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'تم الفوز بالصفقة', 'name_en' => 'Closed Won', 'slug' => 'won', 'probability' => 100, 'color' => 'emerald', 'sort_order' => 5, 'is_won' => true, 'is_lost' => false, 'rotting_days' => 0, 'created_at' => $now, 'updated_at' => $now],
                ['name' => 'خسارة الصفقة', 'name_en' => 'Closed Lost', 'slug' => 'lost', 'probability' => 0, 'color' => 'rose', 'sort_order' => 6, 'is_won' => false, 'is_lost' => true, 'rotting_days' => 0, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        if (!Schema::hasTable('crm_products')) {
            Schema::create('crm_products', function (Blueprint $table) {
                $table->id();
                $table->string('sku', 60)->unique();
                $table->string('name', 180);
                $table->string('name_en', 180)->nullable();
                $table->string('category', 80)->nullable();
                $table->string('unit', 40)->default('Unit');
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(14);
                $table->boolean('is_active')->default(true)->index();
                $table->string('description', 500)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_accounts')) {
            Schema::create('crm_accounts', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 180);
                $table->string('name_en', 180)->nullable();
                $table->string('industry', 100)->nullable();
                $table->string('phone', 40)->nullable()->index();
                $table->string('mobile', 40)->nullable()->index();
                $table->string('email', 160)->nullable();
                $table->string('website', 180)->nullable();
                $table->string('city', 80)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('tax_number', 60)->nullable();
                $table->string('rating', 20)->default('warm')->index();
                $table->string('account_type', 20)->default('prospect')->index();
                $table->decimal('credit_limit', 14, 2)->default(0);
                $table->foreignId('folder_id')->nullable()->constrained('folders')->nullOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_contacts')) {
            Schema::create('crm_contacts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('account_id')->constrained('crm_accounts')->cascadeOnDelete();
                $table->string('name', 160);
                $table->string('job_title', 120)->nullable();
                $table->string('phone', 40)->nullable()->index();
                $table->string('mobile', 40)->nullable()->index();
                $table->string('whatsapp', 40)->nullable();
                $table->string('email', 160)->nullable();
                $table->boolean('is_primary')->default(false);
                $table->string('notes', 255)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_leads')) {
            Schema::create('crm_leads', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('name', 160);
                $table->string('company_name', 180)->nullable();
                $table->string('job_title', 120)->nullable();
                $table->string('phone', 40)->nullable()->index();
                $table->string('mobile', 40)->nullable()->index();
                $table->string('whatsapp', 40)->nullable();
                $table->string('email', 160)->nullable()->index();
                $table->string('source', 40)->default('website')->index();
                $table->string('status', 30)->default('new')->index();
                $table->string('rating', 20)->default('warm')->index();
                $table->unsignedSmallInteger('score')->default(25);
                $table->decimal('estimated_value', 14, 2)->default(0);
                $table->string('currency', 12)->default('EGP');
                $table->string('lost_reason', 255)->nullable();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('converted_account_id')->nullable()->constrained('crm_accounts')->nullOnDelete();
                $table->unsignedBigInteger('converted_deal_id')->nullable();
                $table->timestamp('converted_at')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_deals')) {
            Schema::create('crm_deals', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('title', 200);
                $table->foreignId('account_id')->nullable()->constrained('crm_accounts')->nullOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
                $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->nullOnDelete();
                $table->foreignId('stage_id')->constrained('crm_stages')->restrictOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->decimal('amount', 14, 2)->default(0);
                $table->string('currency', 12)->default('EGP');
                $table->unsignedTinyInteger('probability')->default(20);
                $table->date('expected_close_date')->nullable()->index();
                $table->timestamp('closed_at')->nullable();
                $table->string('source', 40)->default('website');
                $table->string('priority', 20)->default('medium');
                $table->string('lost_reason', 255)->nullable();
                $table->string('next_step', 255)->nullable();
                $table->timestamp('last_activity_at')->nullable()->index();
                $table->foreignId('treasury_sheet_id')->nullable()->constrained('treasury_sheets')->nullOnDelete();
                $table->foreignId('treasury_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_quotes')) {
            Schema::create('crm_quotes', function (Blueprint $table) {
                $table->id();
                $table->string('quote_number', 40)->unique();
                $table->foreignId('deal_id')->nullable()->constrained('crm_deals')->nullOnDelete();
                $table->foreignId('account_id')->nullable()->constrained('crm_accounts')->nullOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
                $table->date('quote_date');
                $table->date('valid_until')->nullable();
                $table->string('status', 30)->default('draft')->index();
                $table->string('currency', 12)->default('EGP');
                $table->decimal('subtotal', 14, 2)->default(0);
                $table->decimal('discount_amount', 14, 2)->default(0);
                $table->decimal('tax_amount', 14, 2)->default(0);
                $table->decimal('total_amount', 14, 2)->default(0);
                $table->text('terms')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('treasury_line_id')->nullable()->constrained('treasury_lines')->nullOnDelete();
                $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_quote_items')) {
            Schema::create('crm_quote_items', function (Blueprint $table) {
                $table->id();
                $table->foreignId('quote_id')->constrained('crm_quotes')->cascadeOnDelete();
                $table->foreignId('product_id')->nullable()->constrained('crm_products')->nullOnDelete();
                $table->string('item_name', 200);
                $table->string('description', 500)->nullable();
                $table->decimal('qty', 12, 2)->default(1);
                $table->decimal('unit_price', 14, 2)->default(0);
                $table->decimal('discount_pct', 5, 2)->default(0);
                $table->decimal('tax_pct', 5, 2)->default(0);
                $table->decimal('line_total', 14, 2)->default(0);
                $table->unsignedInteger('sort_order')->default(1);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_tickets')) {
            Schema::create('crm_tickets', function (Blueprint $table) {
                $table->id();
                $table->string('ticket_number', 40)->unique();
                $table->string('subject', 220);
                $table->text('description')->nullable();
                $table->foreignId('account_id')->nullable()->constrained('crm_accounts')->nullOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
                $table->foreignId('deal_id')->nullable()->constrained('crm_deals')->nullOnDelete();
                $table->string('priority', 20)->default('medium')->index();
                $table->string('status', 30)->default('open')->index();
                $table->string('category', 30)->default('support');
                $table->timestamp('sla_due_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->text('resolution_notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('crm_activities')) {
            Schema::create('crm_activities', function (Blueprint $table) {
                $table->id();
                $table->string('type', 30)->default('call')->index();
                $table->string('subject', 220);
                $table->text('description')->nullable();
                $table->string('outcome', 255)->nullable();
                $table->string('status', 20)->default('planned')->index();
                $table->timestamp('due_at')->nullable()->index();
                $table->timestamp('completed_at')->nullable();
                $table->string('priority', 20)->default('normal');
                $table->foreignId('lead_id')->nullable()->constrained('crm_leads')->cascadeOnDelete();
                $table->foreignId('account_id')->nullable()->constrained('crm_accounts')->cascadeOnDelete();
                $table->foreignId('deal_id')->nullable()->constrained('crm_deals')->cascadeOnDelete();
                $table->foreignId('contact_id')->nullable()->constrained('crm_contacts')->nullOnDelete();
                $table->foreignId('ticket_id')->nullable()->constrained('crm_tickets')->cascadeOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_tickets');
        Schema::dropIfExists('crm_quote_items');
        Schema::dropIfExists('crm_quotes');
        Schema::dropIfExists('crm_deals');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_contacts');
        Schema::dropIfExists('crm_accounts');
        Schema::dropIfExists('crm_products');
        Schema::dropIfExists('crm_stages');

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'can_access_crm')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('can_access_crm');
            });
        }
    }
};
