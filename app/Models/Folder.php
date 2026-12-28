<?php

namespace App\Models;

use App\Services\AccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Folder extends Model
{
    use SoftDeletes;

    public const MODULE_ARCHIVE = 'archive';
    public const MODULE_TREASURY = 'treasury';
    public const MODULE_HR = 'hr';
    public const MODULE_CRM = 'crm';
    public const MODULE_TASKS = 'tasks';
    public const MODULE_IMPORTS = 'imports';

    public const MODULES = [
        self::MODULE_ARCHIVE  => 'عام (الملفات)',
        self::MODULE_TREASURY => 'الخزنة والمالية',
        self::MODULE_HR       => 'الموارد البشرية والمرتبات',
        self::MODULE_CRM      => 'المبيعات والـ CRM',
        self::MODULE_TASKS    => 'المهام والتاسكات',
        self::MODULE_IMPORTS  => 'الاستيراد والشحن',
    ];

    private const MODULE_CATALOG = [
        self::MODULE_ARCHIVE => [
            'label' => 'عام (الملفات)',
            'icon'  => '📁',
            'badge' => 'border-slate-200 bg-slate-50 text-slate-700',
        ],
        self::MODULE_TREASURY => [
            'label' => 'الخزنة والمالية',
            'icon'  => '💰',
            'badge' => 'border-amber-200 bg-amber-50 text-amber-700',
        ],
        self::MODULE_HR => [
            'label' => 'الموارد البشرية والمرتبات',
            'icon'  => '🧑‍💼',
            'badge' => 'border-sky-200 bg-sky-50 text-sky-700',
        ],
        self::MODULE_CRM => [
            'label' => 'المبيعات والـ CRM',
            'icon'  => '🎯',
            'badge' => 'border-indigo-200 bg-indigo-50 text-indigo-700',
        ],
        self::MODULE_TASKS => [
            'label' => 'المهام والتاسكات',
            'icon'  => '✅',
            'badge' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        ],
        self::MODULE_IMPORTS => [
            'label' => 'الاستيراد والشحن',
            'icon'  => '🚢',
            'badge' => 'border-cyan-200 bg-cyan-50 text-cyan-700',
        ],
    ];

    private const EXTRA_MODULE_DICTIONARY = [
        'inventory'     => ['label' => 'المخازن والمستودعات', 'icon' => '📦', 'badge' => 'border-orange-200 bg-orange-50 text-orange-700'],
        'warehouse'     => ['label' => 'المستودعات', 'icon' => '🏭', 'badge' => 'border-orange-200 bg-orange-50 text-orange-700'],
        'accounting'    => ['label' => 'الحسابات العامة', 'icon' => '🧮', 'badge' => 'border-teal-200 bg-teal-50 text-teal-700'],
        'finance'       => ['label' => 'الإدارة المالية', 'icon' => '💳', 'badge' => 'border-teal-200 bg-teal-50 text-teal-700'],
        'projects'      => ['label' => 'إدارة المشاريع', 'icon' => '📐', 'badge' => 'border-violet-200 bg-violet-50 text-violet-700'],
        'purchases'     => ['label' => 'المشتريات والموردين', 'icon' => '🛒', 'badge' => 'border-cyan-200 bg-cyan-50 text-cyan-700'],
        'procurement'   => ['label' => 'المشتريات', 'icon' => '🛒', 'badge' => 'border-cyan-200 bg-cyan-50 text-cyan-700'],
        'sales'         => ['label' => 'المبيعات', 'icon' => '📈', 'badge' => 'border-blue-200 bg-blue-50 text-blue-700'],
        'support'       => ['label' => 'الدعم الفني', 'icon' => '🎧', 'badge' => 'border-pink-200 bg-pink-50 text-pink-700'],
        'assets'        => ['label' => 'الأصول الثابتة', 'icon' => '🏢', 'badge' => 'border-stone-200 bg-stone-50 text-stone-700'],
        'fleet'         => ['label' => 'الأسطول والسيارات', 'icon' => '🚚', 'badge' => 'border-lime-200 bg-lime-50 text-lime-700'],
        'manufacturing' => ['label' => 'التصنيع والإنتاج', 'icon' => '⚙️', 'badge' => 'border-slate-300 bg-slate-100 text-slate-700'],
        'legal'         => ['label' => 'الشؤون القانونية والعقود', 'icon' => '⚖️', 'badge' => 'border-amber-200 bg-amber-50 text-amber-800'],
        'marketing'     => ['label' => 'التسويق', 'icon' => '📣', 'badge' => 'border-fuchsia-200 bg-fuchsia-50 text-fuchsia-700'],
    ];

    private static ?array $resolvedModulesCache = null;

    protected $fillable = ['parent_id', 'module', 'name', 'name_en', 'icon_id', 'created_by'];

    public static function registeredModules(): array
    {
        if (self::$resolvedModulesCache !== null) {
            return self::$resolvedModulesCache;
        }

        $modules = self::MODULE_CATALOG;

        $registerSlug = static function (string $rawSlug, ?string $customLabel = null) use (&$modules): void {
            $slug = strtolower(trim($rawSlug));
            if ($slug === '' || in_array($slug, ['home', 'admin', 'super', 'active', 'auth', 'web', 'guest', 'keep'], true)) {
                return;
            }
            if (isset($modules[$slug])) {
                return;
            }

            $extra = self::EXTRA_MODULE_DICTIONARY[$slug] ?? null;
            $modules[$slug] = [
                'label' => $customLabel ?: ($extra['label'] ?? \Illuminate\Support\Str::headline(str_replace('_', ' ', $slug))),
                'icon'  => $extra['icon'] ?? '🧩',
                'badge' => $extra['badge'] ?? 'border-violet-200 bg-violet-50 text-violet-700',
            ];
        };

        try {
            $discovered = \Illuminate\Support\Facades\Cache::remember('dms.discovered_modules', 300, function () {
                $found = [];

                // 1) Auto-discover from router middleware aliases (Ensure*Access)
                try {
                    foreach (app('router')->getMiddleware() as $alias => $class) {
                        if (
                            is_string($alias)
                            && is_string($class)
                            && preg_match('/\\\\Ensure([A-Za-z0-9]+)Access$/', $class)
                        ) {
                            $found[] = $alias;
                        }
                    }
                } catch (\Throwable) {
                }

                // 2) Auto-discover from users.can_access_* columns
                try {
                    foreach (Schema::getColumnListing('users') as $col) {
                        if (preg_match('/^can_access_([a-z0-9_]+)$/', $col, $m)) {
                            $found[] = $m[1];
                        }
                    }
                } catch (\Throwable) {
                }

                // 3) Auto-discover any module keys already saved in folders table
                try {
                    if (Schema::hasColumn('folders', 'module')) {
                        $dbModules = static::query()
                            ->whereNotNull('module')
                            ->where('module', '!=', '')
                            ->distinct()
                            ->pluck('module')
                            ->all();
                        foreach ($dbModules as $dm) {
                            $found[] = (string) $dm;
                        }
                    }
                } catch (\Throwable) {
                }

                return array_values(array_unique($found));
            });

            foreach ($discovered as $slug) {
                $registerSlug((string) $slug);
            }
        } catch (\Throwable) {
        }

        // 4) Auto-discover optional custom modules stored in settings ('custom_modules')
        try {
            $customJson = Setting::read('custom_modules');
            if (is_string($customJson) && trim($customJson) !== '') {
                $decoded = json_decode($customJson, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $k => $v) {
                        if (is_string($k) && is_string($v)) {
                            $registerSlug($k, $v);
                        } elseif (is_string($k) && is_array($v)) {
                            $registerSlug($k, $v['label'] ?? null);
                        } elseif (is_string($v)) {
                            $registerSlug($v);
                        }
                    }
                }
            }
        } catch (\Throwable) {
        }

        return self::$resolvedModulesCache = $modules;
    }

    public static function accessibleModulesFor(?User $user): array
    {
        $all = self::registeredModules();
        if (!$user) {
            return [self::MODULE_ARCHIVE => $all[self::MODULE_ARCHIVE]];
        }
        if ($user->isAdmin()) {
            return $all;
        }

        return array_filter(
            $all,
            fn ($meta, $key) => $user->canAccessModule((string) $key),
            ARRAY_FILTER_USE_BOTH
        );
    }

    public static function moduleMeta(?string $module): array
    {
        $all = self::registeredModules();
        $key = strtolower(trim((string) ($module ?: self::MODULE_ARCHIVE)));

        return $all[$key] ?? $all[self::MODULE_ARCHIVE];
    }

    public static function moduleLabel(?string $module): string
    {
        return __(self::moduleMeta($module)['label']);
    }

    private static ?bool $moduleColumnCache = null;

    public static function hasModuleColumn(): bool
    {
        if (self::$moduleColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('folders', 'module')) {
                return self::$moduleColumnCache = true;
            }

            Schema::table('folders', function (Blueprint $table) {
                $table->string('module', 50)->default('archive')->index()->after('parent_id');
            });

            return self::$moduleColumnCache = Schema::hasColumn('folders', 'module');
        } catch (\Throwable) {
            return self::$moduleColumnCache = false;
        }
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function parent()   { return $this->belongsTo(Folder::class, 'parent_id'); }
    public function children() { return $this->hasMany(Folder::class, 'parent_id'); }
    public function files()    { return $this->hasMany(StoredFile::class); }
    public function icon()     { return $this->belongsTo(Icon::class); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }

    public function scopeInModule(Builder $query, string $module = self::MODULE_ARCHIVE): Builder
    {
        if (!self::hasModuleColumn()) {
            return $module === self::MODULE_ARCHIVE ? $query : $query->whereRaw('1 = 0');
        }

        return $query->where('module', $module);
    }

    /** Filter folders visible to the given user (admins see all). */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        return $query->whereIn('id', array_keys(app(AccessService::class)->folderLevels($user)));
    }

    /** Full ancestor trail for breadcrumbs. */
    public function breadcrumbs(): array
    {
        $trail = [];
        $folder = $this;
        $guard = 0;
        while ($folder && $guard++ < 100) {
            array_unshift($trail, $folder);
            $folder = $folder->parent;
        }
        return $trail;
    }

    /** Collect all descendant folder IDs to prevent circular moves. */
    public function descendantIds(): array
    {
        $ids = [];
        $queue = [$this->id];
        $visited = [$this->id => true];

        while ($queue) {
            $children = static::whereIn('parent_id', $queue)->pluck('id')->all();
            $queue = [];
            foreach ($children as $childId) {
                if (!isset($visited[$childId])) {
                    $visited[$childId] = true;
                    $ids[] = $childId;
                    $queue[] = $childId;
                }
            }
        }

        return $ids;
    }
}
