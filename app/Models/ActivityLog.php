<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'meta'];

    protected $casts = ['meta' => 'array'];

    public const LABELS = [
        'login'                  => 'تسجيل دخول',
        'uploaded'               => 'رفع ملف',
        'downloaded'             => 'تحميل ملف',
        'viewed'                 => 'معاينة ملف',
        'deleted'                => 'حذف ملف',
        'file_renamed'           => 'إعادة تسمية ملف',
        'file_moved'             => 'نقل ملف',
        'folder_created'         => 'إنشاء فولدر',
        'folder_deleted'         => 'حذف فولدر',
        'folder_renamed'         => 'إعادة تسمية فولدر',
        'folder_moved'           => 'نقل فولدر',
        'icon_changed'           => 'تغيير أيقونة',
        'icon_created'           => 'رفع أيقونة',
        'icon_updated'           => 'تعديل أيقونة',
        'icon_deleted'           => 'حذف أيقونة',
        'permission_granted'     => 'منح صلاحية',
        'permission_revoked'     => 'سحب صلاحية',
        'user_created'           => 'إنشاء مستخدم',
        'user_updated'           => 'تعديل مستخدم',
        'user_deleted'           => 'حذف مستخدم',
        'group_created'          => 'إنشاء مجموعة',
        'group_updated'          => 'تعديل مجموعة',
        'group_deleted'          => 'حذف مجموعة',
        'restored'               => 'استرجاع من السلة',
        'purged'                 => 'حذف نهائي',
        'trash_emptied'          => 'إفراغ السلة',
        'settings_updated'       => 'تعديل الإعدادات',
        'language_created'       => 'إضافة لغة',
        'language_updated'       => 'تعديل لغة',
        'language_deleted'       => 'حذف لغة',
        'translations_updated'   => 'تحديث الترجمات',
        'treasury_line_created'  => 'إضافة سطر خزنة',
        'treasury_line_updated'  => 'تعديل سطر خزنة',
        'treasury_line_deleted'  => 'حذف سطر خزنة',
        'treasury_imported'      => 'استيراد يومية الخزنة',
        'treasury_exported'      => 'تصدير يومية الخزنة',
        'treasury_doc_uploaded'    => 'رفع مستند خزنة',
        'treasury_doc_deleted'     => 'حذف مستند خزنة',
        'treasury_option_saved'    => 'تحديث إعدادات الخزنة',
        'treasury_custody_issued'  => 'صرف عهدة خزنة',
        'treasury_custody_settled' => 'تسوية أو رد عهدة',
        'treasury_custody_deleted' => 'حذف عهدة خزنة',
        'hr_employee_created'    => 'إضافة موظف',
        'hr_employee_updated'    => 'تعديل بيانات موظف',
        'hr_employee_deleted'    => 'حذف موظف',
        'hr_department_saved'    => 'تحديث قسم موارد بشرية',
        'hr_attendance_saved'    => 'تسجيل حضور وانصراف',
        'hr_leave_updated'       => 'تحديث طلب إجازة',
        'hr_advance_saved'       => 'تسجيل سلفة أو مكافأة',
        'hr_mobile_line_saved'   => 'تحديث خط موبيل موظف',
        'hr_telecom_saved'       => 'تسجيل فاتورة اتصالات',
        'hr_total_card_saved'    => 'تحديث كارت توتال / شحن وقود',
        'hr_payroll_generated'   => 'توليد مسير رواتب',
        'hr_payroll_approved'    => 'اعتماد مسير رواتب',
        'hr_payroll_paid'        => 'صرف مسير رواتب',
        'hr_settings_updated'    => 'تحديث إعدادات الموارد البشرية',
        'crm_lead_saved'         => 'تحديث عميل محتمل (Lead)',
        'crm_lead_converted'     => 'تحويل عميل محتمل لصفقة',
        'crm_account_saved'      => 'تحديث حساب عميل',
        'crm_deal_saved'         => 'تحديث صفقة مبيعات',
        'crm_deal_stage_moved'   => 'نقل مرحلة صفقة',
        'crm_deal_treasury'      => 'تحصيل صفقة في الخزنة',
        'crm_quote_saved'        => 'حفظ عرض سعر عميل',
        'crm_activity_saved'     => 'تسجيل متابعة CRM',
        'crm_ticket_saved'       => 'تحديث تذكرة دعم فني',
        'crm_settings_updated'   => 'تحديث إعدادات الـ CRM',
        'task_created'           => 'إنشاء مهمة جديدة',
        'task_updated'           => 'تحديث بيانات مهمة',
        'task_status_changed'    => 'تغيير حالة مهمة',
        'task_followup_logged'   => 'تسجيل متابعة على مهمة',
        'task_deleted'           => 'حذف مهمة',
        'task_settings_updated'  => 'تحديث إعدادات المهام',
        'import_shipment_saved'  => 'حفظ شحنة استيراد',
        'import_stage_changed'   => 'تحديث مرحلة شحنة استيراد',
        'import_supplier_saved'  => 'حفظ مورد خارجي',
        'import_cost_saved'      => 'تسجيل مصروف استيراد',
        'import_cost_treasury'   => 'ترحيل مصروف استيراد للخزنة',
        'import_doc_uploaded'    => 'رفع مستند شحنة استيراد',
        'import_doc_deleted'     => 'حذف مستند شحنة استيراد',
        'import_bank_saved'      => 'حفظ مستند بنكي للاستيراد',
        'import_bank_linked'     => 'ربط مستند بنكي بشحنة',
        'import_bank_treasury'   => 'ترحيل مستند بنكي للخزنة',
        'import_bank_deleted'    => 'حذف مستند بنكي',
        'import_settings_updated'=> 'تحديث إعدادات الاستيراد',
        'impersonation_started'  => 'دخول بحساب مستخدم',
        'impersonation_ended'    => 'إنهاء الدخول بحساب مستخدم',
        'profile_updated'        => 'تعديل الحساب الشخصي',
    ];

    public function subject()
    {
        return $this->morphTo()->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function label(): string
    {
        $raw = self::LABELS[$this->action] ?? $this->action;
        return __($raw);
    }

    public static function record(string $action, ?Model $subject = null, array $meta = []): void
    {
        if ($subject && !isset($meta['name'])) {
            if (!empty($subject->name)) {
                $meta['name'] = $subject->name;
            } elseif (!empty($subject->document_number)) {
                $meta['name'] = $subject->document_number;
            }
        }

        static::create([
            'user_id'      => auth()->id(),
            'action'       => $action,
            'subject_type' => $subject?->getMorphClass(),
            'subject_id'   => $subject?->getKey(),
            'meta'         => $meta ?: null,
        ]);
    }
}
