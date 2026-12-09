<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'can_access_tasks')) {
            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_crm')
                    ? 'can_access_crm'
                    : (Schema::hasColumn('users', 'can_access_hr') ? 'can_access_hr' : 'can_access_treasury');
                $table->boolean('can_access_tasks')->default(false)->after($after);
            });
        }

        if (!Schema::hasTable('task_boards')) {
            Schema::create('task_boards', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('name_en')->nullable();
                $table->string('color', 30)->default('indigo');
                $table->string('icon', 20)->default('📋');
                $table->string('description')->nullable();
                $table->unsignedInteger('sort_order')->default(1);
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('work_tasks')) {
            Schema::create('work_tasks', function (Blueprint $table) {
                $table->id();
                $table->string('code', 30)->unique();
                $table->foreignId('board_id')->nullable()->constrained('task_boards')->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->string('status', 30)->default('todo')->index();
                $table->string('priority', 20)->default('medium')->index();
                $table->string('category', 30)->default('general')->index();
                $table->unsignedTinyInteger('progress_pct')->default(0);
                $table->date('start_date')->nullable();
                $table->dateTime('due_date')->nullable()->index();
                $table->timestamp('completed_at')->nullable();
                $table->decimal('estimated_hours', 6, 2)->default(0);
                $table->decimal('actual_hours', 6, 2)->default(0);
                $table->string('recurrence', 20)->default('none');
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedBigInteger('hr_department_id')->nullable()->index();
                $table->unsignedBigInteger('folder_id')->nullable()->index();
                $table->unsignedBigInteger('crm_account_id')->nullable()->index();
                $table->unsignedBigInteger('crm_deal_id')->nullable()->index();
                $table->timestamp('last_followup_at')->nullable();
                $table->dateTime('next_followup_at')->nullable()->index();
                $table->string('tags')->nullable();
                $table->integer('sort_order')->default(0);
                $table->timestamps();
                $table->softDeletes();
            });
        }

        if (!Schema::hasTable('task_checklists')) {
            Schema::create('task_checklists', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('work_tasks')->cascadeOnDelete();
                $table->string('title');
                $table->boolean('is_done')->default(false);
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->date('due_date')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('task_followups')) {
            Schema::create('task_followups', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('work_tasks')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('type', 30)->default('followup');
                $table->text('note');
                $table->unsignedTinyInteger('progress_pct')->nullable();
                $table->decimal('hours_spent', 5, 2)->default(0);
                $table->dateTime('next_followup_at')->nullable();
                $table->boolean('needs_action')->default(false);
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('task_watchers')) {
            Schema::create('task_watchers', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('work_tasks')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
                $table->unique(['task_id', 'user_id']);
            });
        }

        if (!Schema::hasTable('task_attachments')) {
            Schema::create('task_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('task_id')->constrained('work_tasks')->cascadeOnDelete();
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('original_name');
                $table->string('stored_path');
                $table->string('mime_type')->nullable();
                $table->unsignedBigInteger('size')->default(0);
                $table->timestamps();
            });
        }

        if (Schema::hasTable('task_boards') && DB::table('task_boards')->count() === 0) {
            $now = now();
            DB::table('task_boards')->insert([
                [
                    'name'        => 'المهام التشغيلية واليومية',
                    'name_en'     => 'Daily Operations',
                    'color'       => 'indigo',
                    'icon'        => '📋',
                    'description' => 'Daily operational assignments and routine team tasks',
                    'sort_order'  => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ],
                [
                    'name'        => 'مشاريع وتنفيذ',
                    'name_en'     => 'Projects & Delivery',
                    'color'       => 'emerald',
                    'icon'        => '🚀',
                    'description' => 'Project deliverables, milestones, and cross-team workflows',
                    'sort_order'  => 2,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ],
                [
                    'name'        => 'متابعات العملاء والإدارة',
                    'name_en'     => 'Client & Admin Follow-ups',
                    'color'       => 'amber',
                    'icon'        => '🔔',
                    'description' => 'Administrative follow-ups, client coordination, and reviews',
                    'sort_order'  => 3,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ],
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('task_attachments');
        Schema::dropIfExists('task_watchers');
        Schema::dropIfExists('task_followups');
        Schema::dropIfExists('task_checklists');
        Schema::dropIfExists('work_tasks');
        Schema::dropIfExists('task_boards');

        if (Schema::hasColumn('users', 'can_access_tasks')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('can_access_tasks');
            });
        }
    }
};
