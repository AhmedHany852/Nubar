<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\User;

class PermissionCatalog
{
    private const CORE_MODULES = [
        'home' => [
            'label'      => 'الرئيسية ولوحة التحكم',
            'icon'       => '🏠',
            'super_only' => false,
            'items'      => [
                'home.view' => 'الدخول للصفحة الرئيسية',
            ],
        ],
        'files' => [
            'label'      => 'الملفات والأرشيف',
            'icon'       => '📁',
            'super_only' => false,
            'items'      => [
                'files.analytics'      => 'إحصائيات الملفات',
                'files.search_content' => 'البحث داخل الملفات',
                'files.root_manage'    => 'إنشاء فولدرات رئيسية والرفع في الرئيسية',
            ],
        ],
        'treasury' => [
            'label'      => 'الخزنة والمالية',
            'icon'       => '💰',
            'super_only' => false,
            'items'      => [
                'treasury.view'               => 'يومية الخزنة',
                'treasury.custodies'          => 'العُهد والتسويات (إدارة كاملة)',
                'treasury.responsible_report' => 'تقرير عُهد المسؤولين',
                'treasury.sector_report'      => 'تقارير القطاعات والفواتير',
                'treasury.analytics'          => 'إحصائيات الخزنة',
                'treasury.archive'            => 'أرشيف الخزنة',
                'treasury.settings'           => 'إعدادات الخزنة والمسؤولين',
            ],
        ],
        'hr' => [
            'label'      => 'الموارد البشرية والمرتبات',
            'icon'       => '👥',
            'super_only' => false,
            'items'      => [
                'hr.employees'   => 'الموظفون والأقسام',
                'hr.attendance'  => 'الحضور والانصراف',
                'hr.telecom'     => 'فواتير الموبيل والخطوط',
                'hr.total_cards' => 'كروت توتال والوقود',
                'hr.leaves'      => 'السلف والتحاليل والإجازات',
                'hr.payroll'     => 'مسير المرتبات',
                'hr.analytics'   => 'إحصائيات الموارد البشرية',
                'hr.settings'    => 'إعدادات الموارد البشرية',
            ],
        ],
        'crm' => [
            'label'      => 'المبيعات والـ CRM',
            'icon'       => '💼',
            'super_only' => false,
            'items'      => [
                'crm.deals'      => 'مسار الصفقات (Kanban)',
                'crm.leads'      => 'العملاء المحتملون',
                'crm.accounts'   => 'العملاء والحسابات',
                'crm.quotes'     => 'عروض الأسعار',
                'crm.activities' => 'المتابعات والمهام',
                'crm.tickets'    => 'الدعم الفني SLA',
                'crm.analytics'  => 'إحصائيات المبيعات',
                'crm.settings'   => 'إعدادات الـ CRM',
            ],
        ],
        'tasks' => [
            'label'      => 'المهام والتاسكات',
            'icon'       => '📋',
            'super_only' => false,
            'items'      => [
                'tasks.board'     => 'لوحة المهام (Kanban)',
                'tasks.followups' => 'رادار متابعة التاسكات',
                'tasks.analytics' => 'إحصائيات المهام',
                'tasks.settings'  => 'إعدادات المهام',
            ],
        ],
        'imports' => [
            'label'      => 'الاستيراد والشحن والجمارك',
            'icon'       => '🚢',
            'super_only' => false,
            'items'      => [
                'imports.shipments' => 'الشحنات وملفات الاستيراد',
                'imports.bank'      => 'مستندات البنك والاعتمادات',
                'imports.suppliers' => 'الموردون الخارجيون',
                'imports.costs'     => 'التكاليف والترحيل للخزنة',
                'imports.analytics' => 'إحصائيات الاستيراد',
                'imports.settings'  => 'إعدادات الاستيراد',
            ],
        ],
        'admin' => [
            'label'      => 'الإدارة والصلاحيات',
            'icon'       => '🛡️',
            'super_only' => false,
            'items'      => [
                'admin.dashboard' => 'لوحة تحكم الإدارة',
                'admin.users'     => 'إدارة المستخدمين',
                'admin.groups'    => 'إدارة المجموعات والصلاحيات',
            ],
        ],
        'super' => [
            'label'      => 'إعدادات النظام المتقدمة',
            'icon'       => '👑',
            'super_only' => true,
            'items'      => [
                'admin.activity'  => 'سجل النشاط',
                'admin.trash'     => 'سلة المحذوفات',
                'admin.icons'     => 'إدارة الأيقونات',
                'admin.languages' => 'اللغات والترجمات',
                'admin.settings'  => 'إعدادات الشركة',
            ],
        ],
    ];

    public static function modules(): array
    {
        $modules = self::CORE_MODULES;

        try {
            $builtin = [
                Folder::MODULE_ARCHIVE,
                Folder::MODULE_TREASURY,
                Folder::MODULE_HR,
                Folder::MODULE_CRM,
                Folder::MODULE_TASKS,
                Folder::MODULE_IMPORTS,
            ];

            foreach (Folder::registeredModules() as $slug => $meta) {
                if (in_array($slug, $builtin, true) || isset($modules[$slug])) {
                    continue;
                }
                $modules[$slug] = [
                    'label'      => $meta['label'] ?? $slug,
                    'icon'       => $meta['icon'] ?? '🧩',
                    'super_only' => false,
                    'items'      => [
                        $slug . '.view' => 'الدخول واستعراض المديول',
                    ],
                ];
            }
        } catch (\Throwable) {
        }

        return $modules;
    }

    public static function modulesForActor(?User $actor): array
    {
        $isSuper = $actor && $actor->isSuperAdmin();

        return array_filter(
            self::modules(),
            fn (array $mod) => $isSuper || empty($mod['super_only'])
        );
    }

    public static function moduleKeys(string $module): array
    {
        $modules = self::modules();

        return array_keys($modules[$module]['items'] ?? []);
    }

    public static function allKeys(?User $actor = null): array
    {
        $source = $actor ? self::modulesForActor($actor) : self::modules();
        $keys = [];
        foreach ($source as $mod) {
            foreach (array_keys($mod['items']) as $k) {
                $keys[] = $k;
            }
        }

        return $keys;
    }

    public static function superOnlyKeys(): array
    {
        return array_keys(self::CORE_MODULES['super']['items']);
    }

    public static function isSuperOnly(string $permission): bool
    {
        return in_array($permission, self::superOnlyKeys(), true);
    }

    public static function sanitize(array $input, ?User $actor = null, array $preserveExisting = []): array
    {
        $allowed = self::allKeys($actor);
        $clean = [];
        foreach ($input as $perm) {
            if (is_string($perm) && in_array($perm, $allowed, true) && !in_array($perm, $clean, true)) {
                $clean[] = $perm;
            }
        }

        if ($actor && !$actor->isSuperAdmin()) {
            foreach ($preserveExisting as $perm) {
                if (is_string($perm) && self::isSuperOnly($perm) && !in_array($perm, $clean, true)) {
                    $clean[] = $perm;
                }
            }
        }

        return $clean;
    }

    public static function summarizeModules(array $permissions): array
    {
        $out = [];
        foreach (self::modules() as $modKey => $mod) {
            $keys = array_keys($mod['items']);
            $matched = array_values(array_intersect($keys, $permissions));
            if ($matched !== []) {
                $out[$modKey] = [
                    'label' => $mod['label'],
                    'icon'  => $mod['icon'],
                    'count' => count($matched),
                    'total' => count($keys),
                ];
            }
        }

        return $out;
    }

    /**
     * Ready-made 1-click permission templates for fast, consistent employee onboarding.
     */
    public static function rolePresets(?User $actor = null): array
    {
        $allowed = self::allKeys($actor);
        $filterAllowed = static fn (array $keys): array => array_values(array_intersect($keys, $allowed));

        $presets = [
            'employee' => [
                'label' => 'موظف (لوحتي + عُهدي فقط)',
                'icon'  => '🙋',
                'keys'  => [],
            ],
            'sub_treasury' => [
                'label' => 'أمين خزنة فرعية',
                'icon'  => '🏦',
                'keys'  => ['treasury.view', 'treasury.custodies'],
            ],
            'sector_head' => [
                'label' => 'مسؤول قطاع / عُهد',
                'icon'  => '🏛️',
                'keys'  => ['treasury.responsible_report', 'treasury.sector_report', 'tasks.board', 'tasks.followups'],
            ],
            'treasury_manager' => [
                'label' => 'محاسب / مدير خزنة',
                'icon'  => '💰',
                'keys'  => array_merge(self::moduleKeys('treasury'), ['imports.costs', 'home.view']),
            ],
            'hr_manager' => [
                'label' => 'موارد بشرية HR',
                'icon'  => '👥',
                'keys'  => array_merge(self::moduleKeys('hr'), ['home.view']),
            ],
            'crm_sales' => [
                'label' => 'مبيعات و CRM',
                'icon'  => '💼',
                'keys'  => array_merge(self::moduleKeys('crm'), ['tasks.board', 'tasks.followups', 'home.view']),
            ],
            'imports_officer' => [
                'label' => 'مسؤول استيراد وشحن',
                'icon'  => '🚢',
                'keys'  => array_merge(self::moduleKeys('imports'), ['home.view']),
            ],
            'full_manager' => [
                'label' => 'مدير عام (كل المديولات)',
                'icon'  => '⭐',
                'keys'  => array_values(array_filter($allowed, static fn ($k) => !self::isSuperOnly($k))),
            ],
        ];

        $out = [];
        foreach ($presets as $id => $p) {
            $out[$id] = [
                'label' => $p['label'],
                'icon'  => $p['icon'],
                'keys'  => $filterAllowed($p['keys']),
            ];
        }

        return $out;
    }
}
