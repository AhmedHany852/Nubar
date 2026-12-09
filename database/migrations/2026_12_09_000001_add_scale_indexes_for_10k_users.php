<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $addIndex = function (string $table, array $columns, string $name): void {
            if (!Schema::hasTable($table)) {
                return;
            }
            foreach ($columns as $col) {
                if (!Schema::hasColumn($table, $col)) {
                    return;
                }
            }
            try {
                if (method_exists(Schema::class, 'hasIndex') && Schema::hasIndex($table, $name)) {
                    return;
                }
            } catch (\Throwable) {
            }
            try {
                Schema::table($table, function (Blueprint $tbl) use ($columns, $name) {
                    $tbl->index($columns, $name);
                });
            } catch (\Throwable) {
            }
        };

        $addIndex('users', ['is_active', 'name'], 'idx_users_active_name');
        $addIndex('users', ['role', 'is_active'], 'idx_users_role_active');

        $addIndex('work_tasks', ['assigned_to', 'status'], 'idx_tasks_assignee_status');
        $addIndex('work_tasks', ['created_by', 'status'], 'idx_tasks_creator_status');
        $addIndex('work_tasks', ['board_id', 'status'], 'idx_tasks_board_status');
        $addIndex('work_tasks', ['status', 'due_date'], 'idx_tasks_status_due');
        $addIndex('task_followups', ['task_id', 'created_at'], 'idx_task_fu_task_created');
        $addIndex('task_followups', ['user_id', 'created_at'], 'idx_task_fu_user_created');

        $addIndex('crm_leads', ['owner_id', 'status'], 'idx_crm_leads_owner_status');
        $addIndex('crm_leads', ['created_by', 'status'], 'idx_crm_leads_creator_status');
        $addIndex('crm_accounts', ['owner_id', 'account_type'], 'idx_crm_acc_owner_type');
        $addIndex('crm_accounts', ['created_by', 'account_type'], 'idx_crm_acc_creator_type');
        $addIndex('crm_accounts', ['name'], 'idx_crm_acc_name');
        $addIndex('crm_deals', ['owner_id', 'stage_id'], 'idx_crm_deals_owner_stage');
        $addIndex('crm_deals', ['created_by', 'stage_id'], 'idx_crm_deals_creator_stage');
        $addIndex('crm_quotes', ['owner_id', 'status'], 'idx_crm_quotes_owner_status');
        $addIndex('crm_quotes', ['created_by', 'status'], 'idx_crm_quotes_creator_status');
        $addIndex('crm_activities', ['assigned_to', 'status', 'due_at'], 'idx_crm_act_assignee_status_due');
        $addIndex('crm_activities', ['created_by', 'status'], 'idx_crm_act_creator_status');
        $addIndex('crm_tickets', ['assigned_to', 'status'], 'idx_crm_tkt_assignee_status');
        $addIndex('crm_tickets', ['created_by', 'status'], 'idx_crm_tkt_creator_status');

        $addIndex('hr_employees', ['status', 'department_id'], 'idx_hr_emp_status_dept');
        $addIndex('hr_employees', ['name'], 'idx_hr_emp_name');
        $addIndex('hr_attendance_logs', ['work_date', 'status'], 'idx_hr_att_date_status');
        $addIndex('hr_advances', ['payroll_month', 'type'], 'idx_hr_adv_month_type');
        $addIndex('hr_telecom_bills', ['payroll_month', 'category'], 'idx_hr_tel_month_cat');

        $addIndex('treasury_lines', ['sheet_id', 'entry_date'], 'idx_tr_lines_sheet_date');
        $addIndex('stored_files', ['folder_id', 'name'], 'idx_files_folder_name');
        $addIndex('stored_files', ['uploaded_by'], 'idx_files_uploader');
        $addIndex('folders', ['parent_id', 'name'], 'idx_folders_parent_name');
        $addIndex('activity_logs', ['user_id', 'created_at'], 'idx_logs_user_created');
    }

    public function down(): void
    {
    }
};
