<?php

namespace App\Models;

use App\Services\PermissionCatalog;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER  = 'user';

    protected $fillable = ['name', 'job_title', 'email', 'password', 'locale', 'can_access_treasury', 'can_access_home', 'can_access_hr', 'can_access_crm', 'can_access_tasks', 'can_access_imports', 'permissions'];

    protected $hidden = ['password', 'remember_token'];

    private static ?bool $jobTitleColumnCache = null;
    private static ?bool $homeColumnCache = null;
    private static ?bool $hrColumnCache = null;
    private static ?bool $crmColumnCache = null;
    private static ?bool $tasksColumnCache = null;
    private static ?bool $importsColumnCache = null;
    private static ?bool $permissionsColumnCache = null;
    private ?array $resolvedPermissionsCache = null;

    protected function casts(): array
    {
        return [
            'email_verified_at'   => 'datetime',
            'last_login_at'       => 'datetime',
            'password'            => 'hashed',
            'is_active'           => 'boolean',
            'can_access_treasury' => 'boolean',
            'can_access_home'     => 'boolean',
            'can_access_hr'       => 'boolean',
            'can_access_crm'      => 'boolean',
            'can_access_tasks'    => 'boolean',
            'can_access_imports'  => 'boolean',
            'permissions'         => 'array',
        ];
    }

    public static function hasJobTitleColumn(): bool
    {
        if (self::$jobTitleColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'job_title')) {
                return self::$jobTitleColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $table->string('job_title', 150)->nullable()->after('name');
            });

            return self::$jobTitleColumnCache = Schema::hasColumn('users', 'job_title');
        } catch (\Throwable) {
            return self::$jobTitleColumnCache = false;
        }
    }

    public static function hasHomeColumn(): bool
    {
        if (self::$homeColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'can_access_home')) {
                return self::$homeColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $table->boolean('can_access_home')->default(false)->after('can_access_treasury');
            });

            return self::$homeColumnCache = Schema::hasColumn('users', 'can_access_home');
        } catch (\Throwable) {
            return self::$homeColumnCache = false;
        }
    }

    public static function hasHrColumn(): bool
    {
        if (self::$hrColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'can_access_hr')) {
                return self::$hrColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_home') ? 'can_access_home' : 'can_access_treasury';
                $table->boolean('can_access_hr')->default(false)->after($after);
            });

            return self::$hrColumnCache = Schema::hasColumn('users', 'can_access_hr');
        } catch (\Throwable) {
            return self::$hrColumnCache = false;
        }
    }

    public static function hasCrmColumn(): bool
    {
        if (self::$crmColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'can_access_crm')) {
                return self::$crmColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_hr') ? 'can_access_hr' : 'can_access_treasury';
                $table->boolean('can_access_crm')->default(false)->after($after);
            });

            return self::$crmColumnCache = Schema::hasColumn('users', 'can_access_crm');
        } catch (\Throwable) {
            return self::$crmColumnCache = false;
        }
    }

    public static function hasTasksColumn(): bool
    {
        if (self::$tasksColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'can_access_tasks')) {
                return self::$tasksColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_crm') ? 'can_access_crm' : 'can_access_treasury';
                $table->boolean('can_access_tasks')->default(false)->after($after);
            });

            return self::$tasksColumnCache = Schema::hasColumn('users', 'can_access_tasks');
        } catch (\Throwable) {
            return self::$tasksColumnCache = false;
        }
    }

    public static function hasImportsColumn(): bool
    {
        if (self::$importsColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'can_access_imports')) {
                return self::$importsColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_tasks') ? 'can_access_tasks' : 'can_access_treasury';
                $table->boolean('can_access_imports')->default(false)->after($after);
            });

            return self::$importsColumnCache = Schema::hasColumn('users', 'can_access_imports');
        } catch (\Throwable) {
            return self::$importsColumnCache = false;
        }
    }

    public static function hasPermissionsColumn(): bool
    {
        if (self::$permissionsColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('users', 'permissions')) {
                return self::$permissionsColumnCache = true;
            }

            Schema::table('users', function (Blueprint $table) {
                $after = Schema::hasColumn('users', 'can_access_tasks') ? 'can_access_tasks' : 'can_access_treasury';
                $table->json('permissions')->nullable()->after($after);
            });

            return self::$permissionsColumnCache = Schema::hasColumn('users', 'permissions');
        } catch (\Throwable) {
            return self::$permissionsColumnCache = false;
        }
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER, self::ROLE_ADMIN], true);
    }

    public function directConfiguredPermissions(): array
    {
        $direct = [];
        $hasExplicit = self::hasPermissionsColumn() && $this->permissions !== null;

        if ($hasExplicit) {
            foreach ((array) $this->permissions as $p) {
                if (is_string($p) && $p !== '') {
                    $direct[] = $p;
                }
            }
        } else {
            if (self::hasHomeColumn() && (bool) $this->can_access_home) {
                $direct[] = 'home.view';
            }
            if ((bool) $this->can_access_treasury) {
                $direct = array_merge($direct, ['treasury.view', 'treasury.custodies', 'treasury.responsible_report', 'treasury.sector_report', 'treasury.analytics', 'treasury.archive']);
            }
            if (self::hasHrColumn() && (bool) $this->can_access_hr) {
                $direct = array_merge($direct, PermissionCatalog::moduleKeys('hr'));
            }
            if (self::hasCrmColumn() && (bool) $this->can_access_crm) {
                $direct = array_merge($direct, PermissionCatalog::moduleKeys('crm'));
            }
            if (self::hasTasksColumn() && (bool) $this->can_access_tasks) {
                $direct = array_merge($direct, PermissionCatalog::moduleKeys('tasks'));
            }
            if (self::hasImportsColumn() && (bool) $this->can_access_imports) {
                $direct = array_merge($direct, PermissionCatalog::moduleKeys('imports'));
            }
        }

        try {
            foreach (array_keys(Folder::registeredModules()) as $slug) {
                if (in_array($slug, [Folder::MODULE_ARCHIVE, Folder::MODULE_TREASURY, Folder::MODULE_HR, Folder::MODULE_CRM, Folder::MODULE_TASKS, Folder::MODULE_IMPORTS], true)) {
                    continue;
                }
                $col = 'can_access_' . \Illuminate\Support\Str::snake($slug);
                if (Schema::hasColumn('users', $col) && (bool) $this->getAttribute($col)) {
                    $direct[] = $slug . '.view';
                }
            }
        } catch (\Throwable) {
        }

        return array_values(array_unique($direct));
    }

    public function groupPermissions(): array
    {
        if (!Group::hasPermissionsColumn()) {
            return [];
        }

        $groups = $this->relationLoaded('groups')
            ? $this->groups
            : $this->groups()->get(['groups.id', 'groups.permissions']);

        $perms = [];
        foreach ($groups as $g) {
            foreach ((array) ($g->permissions ?? []) as $p) {
                if (is_string($p) && $p !== '') {
                    $perms[] = $p;
                }
            }
        }

        return array_values(array_unique($perms));
    }

    public function allPermissions(): array
    {
        if ($this->resolvedPermissionsCache !== null) {
            return $this->resolvedPermissionsCache;
        }

        return $this->resolvedPermissionsCache = array_values(array_unique(array_merge(
            $this->directConfiguredPermissions(),
            $this->groupPermissions()
        )));
    }

    public function clearPermissionsCache(): void
    {
        $this->resolvedPermissionsCache = null;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($this->isAdmin() && !PermissionCatalog::isSuperOnly($permission)) {
            return true;
        }

        return in_array($permission, $this->allPermissions(), true);
    }

    public function hasAnyPermission(array $permissions): bool
    {
        foreach ($permissions as $p) {
            if (is_string($p) && $this->hasPermission($p)) {
                return true;
            }
        }

        return false;
    }

    public function canAccessTreasury(): bool
    {
        return $this->hasAnyPermission(PermissionCatalog::moduleKeys('treasury'));
    }

    public function canAccessHome(): bool
    {
        return $this->hasPermission('home.view');
    }

    public function canAccessHr(): bool
    {
        return $this->hasAnyPermission(PermissionCatalog::moduleKeys('hr'));
    }

    public function canAccessCrm(): bool
    {
        return $this->hasAnyPermission(PermissionCatalog::moduleKeys('crm'));
    }

    public function canAccessTasks(): bool
    {
        return $this->hasAnyPermission(PermissionCatalog::moduleKeys('tasks'));
    }

    public function canAccessImports(): bool
    {
        return $this->hasAnyPermission(PermissionCatalog::moduleKeys('imports'));
    }

    public function canAccessModule(string $module): bool
    {
        $key = strtolower(trim($module));
        if ($key === '' || $key === Folder::MODULE_ARCHIVE) {
            return true;
        }
        if ($this->isAdmin()) {
            return true;
        }

        $modKeys = PermissionCatalog::moduleKeys($key);
        if (!empty($modKeys) && $this->hasAnyPermission($modKeys)) {
            return true;
        }

        $method = 'canAccess' . \Illuminate\Support\Str::studly($key);
        if (method_exists($this, $method)) {
            return (bool) $this->{$method}();
        }

        $column = 'can_access_' . \Illuminate\Support\Str::snake($key);
        if (array_key_exists($column, $this->attributes) || Schema::hasColumn('users', $column)) {
            return (bool) $this->getAttribute($column);
        }

        return false;
    }

    public function accessibleNonArchiveModules(): array
    {
        $keys = [];
        foreach (Folder::registeredModules() as $modKey => $meta) {
            if ($modKey !== Folder::MODULE_ARCHIVE && $this->canAccessModule((string) $modKey)) {
                $keys[] = (string) $modKey;
            }
        }

        return $keys;
    }

    public function canManage(User $target): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }
        if ($this->isAdmin()) {
            return $target->role === self::ROLE_USER;
        }

        return $this->hasPermission('admin.users') && $target->role === self::ROLE_USER;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER => __('سوبر ادمن'),
            self::ROLE_ADMIN => __('ادمن'),
            default          => __('مستخدم'),
        };
    }

    public function hrEmployee(): HasOne
    {
        return $this->hasOne(HrEmployee::class, 'user_id');
    }

    public function getResolvedJobTitleAttribute(): string
    {
        if (array_key_exists('job_title', $this->attributes)) {
            $direct = trim((string) ($this->attributes['job_title'] ?? ''));
            if ($direct !== '') {
                return $direct;
            }
        }

        // 1) HR employee linked by user_id, email, or exact name
        try {
            if (Schema::hasTable('hr_employees')) {
                $emp = $this->relationLoaded('hrEmployee')
                    ? $this->hrEmployee
                    : $this->hrEmployee()->first(['id', 'user_id', 'job_title', 'job_title_en']);
                if ($emp && trim((string) $emp->display_job_title) !== '') {
                    return trim((string) $emp->display_job_title);
                }

                $email = trim((string) ($this->attributes['email'] ?? ''));
                if ($email !== '') {
                    $byEmail = HrEmployee::whereRaw('LOWER(TRIM(email)) = ?', [mb_strtolower($email, 'UTF-8')])
                        ->first(['id', 'job_title', 'job_title_en']);
                    if ($byEmail && trim((string) $byEmail->display_job_title) !== '') {
                        return trim((string) $byEmail->display_job_title);
                    }
                }

                $name = trim((string) ($this->attributes['name'] ?? ''));
                if ($name !== '') {
                    $lowerName = mb_strtolower($name, 'UTF-8');
                    $byName = HrEmployee::where(function ($w) use ($lowerName) {
                        $w->whereRaw('LOWER(TRIM(name)) = ?', [$lowerName])
                            ->orWhereRaw('LOWER(TRIM(name_en)) = ?', [$lowerName]);
                    })->first(['id', 'job_title', 'job_title_en']);
                    if ($byName && trim((string) $byName->display_job_title) !== '') {
                        return trim((string) $byName->display_job_title);
                    }
                }
            }
        } catch (\Throwable) {
        }

        // 2) Previously assigned title in treasury_sector_leaders
        try {
            if ($this->exists && Schema::hasTable('treasury_sector_leaders')) {
                $leader = TreasurySectorLeader::where('head_user_id', $this->id)
                    ->whereNotNull('head_name')
                    ->orderByDesc('updated_at')
                    ->first(['head_name']);
                if ($leader) {
                    $extracted = self::extractTitleFromLabel((string) $leader->head_name, (string) $this->name);
                    if ($extracted !== '') {
                        return $extracted;
                    }
                }
            }
        } catch (\Throwable) {
        }

        return '';
    }

    public static function extractTitleFromLabel(string $label, string $userName): string
    {
        $cleanLabel = trim($label);
        $cleanName = trim($userName);
        if ($cleanLabel === '') {
            return '';
        }

        foreach ([' — ', ' – ', ' - ', ' | '] as $sep) {
            if (str_contains($cleanLabel, $sep)) {
                [$left, $right] = array_map('trim', explode($sep, $cleanLabel, 2));
                if ($cleanName !== '' && mb_strtolower($left, 'UTF-8') === mb_strtolower($cleanName, 'UTF-8')) {
                    return $right;
                }
            }
        }

        if ($cleanName !== '' && mb_strtolower($cleanLabel, 'UTF-8') === mb_strtolower($cleanName, 'UTF-8')) {
            return '';
        }

        return $cleanLabel;
    }

    public function getDisplayLabelWithTitleAttribute(): string
    {
        $title = $this->resolved_job_title;
        if ($title !== '') {
            return $this->name . ' — ' . $title;
        }

        return (string) $this->name;
    }

    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Group::class);
    }

    public function uploads(): HasMany
    {
        return $this->hasMany(StoredFile::class, 'uploaded_by');
    }

    public static function activeChoices(int $limit = 60, array $ensureIds = []): EloquentCollection
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ensureIds), fn ($id) => $id > 0)));
        $list = static::where('is_active', true)
            ->orderBy('name')
            ->limit($limit)
            ->get(['id', 'name', 'email']);

        if (!empty($ids)) {
            $missing = array_diff($ids, $list->pluck('id')->all());
            if (!empty($missing)) {
                $extras = static::whereIn('id', $missing)->get(['id', 'name', 'email']);
                $list = $list->merge($extras)->sortBy('name')->values();
            }
        }

        return $list;
    }

    public static function hasLargeDirectory(): bool
    {
        try {
            return (bool) Cache::remember('dms.users_over_60', 300, fn () => static::where('is_active', true)->skip(60)->exists());
        } catch (\Throwable) {
            return false;
        }
    }

    public static function clearDirectoryCache(): void
    {
        try {
            Cache::forget('dms.users_over_60');
        } catch (\Throwable) {
        }
    }
}
