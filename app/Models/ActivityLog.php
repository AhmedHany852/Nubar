<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ActivityLog extends Model
{
    protected $fillable = ['user_id', 'action', 'subject_type', 'subject_id', 'meta'];

    protected $casts = ['meta' => 'array'];

    public const LABELS = [
        'login'                 => '🔑 تسجيل دخول',
        'uploaded'              => '⬆️ رفع ملف',
        'downloaded'            => '⬇️ تحميل ملف',
        'viewed'                => '👁️ معاينة ملف',
        'deleted'               => '🗑️ حذف ملف',
        'file_renamed'          => '✏️ إعادة تسمية ملف',
        'file_moved'            => '📦 نقل ملف',
        'folder_created'        => '📁 إنشاء فولدر',
        'folder_deleted'        => '🗑️ حذف فولدر',
        'folder_renamed'        => '✏️ إعادة تسمية فولدر',
        'folder_moved'          => '📦 نقل فولدر',
        'icon_changed'          => '🎨 تغيير أيقونة',
        'icon_created'          => '🖼️ رفع أيقونة',
        'icon_updated'          => '🖼️ تعديل أيقونة',
        'icon_deleted'          => '🖼️ حذف أيقونة',
        'permission_granted'    => '🔐 منح صلاحية',
        'permission_revoked'    => '🔓 سحب صلاحية',
        'user_created'          => '👤 إنشاء مستخدم',
        'user_updated'          => '👤 تعديل مستخدم',
        'user_deleted'          => '👤 حذف مستخدم',
        'group_created'         => '🏷️ إنشاء مجموعة',
        'group_updated'         => '🏷️ تعديل مجموعة',
        'group_deleted'         => '🏷️ حذف مجموعة',
        'restored'              => '♻️ استرجاع من السلة',
        'purged'                => '❌ حذف نهائي',
        'trash_emptied'         => '❌ إفراغ السلة',
        'settings_updated'      => '⚙️ تعديل الإعدادات',
        'impersonation_started' => '🕵️ دخول بحساب مستخدم',
        'impersonation_ended'   => '🕵️ إنهاء الدخول بحساب مستخدم',
        'profile_updated'       => '👤 تعديل الحساب الشخصي',
    ];

    public function subject() { return $this->morphTo()->withTrashed(); }
    public function user()    { return $this->belongsTo(User::class); }

    public function label(): string
    {
        return self::LABELS[$this->action] ?? $this->action;
    }

    public static function record(string $action, ?Model $subject = null, array $meta = []): void
    {
        if ($subject && !isset($meta['name']) && !empty($subject->name)) {
            $meta['name'] = $subject->name;   // نحفظ الاسم عشان يفضل ظاهر حتى بعد الحذف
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
