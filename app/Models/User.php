<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    protected $fillable = ['name', 'email', 'password', 'locale', 'can_access_treasury', 'can_access_home', 'can_access_hr', 'can_access_crm', 'can_access_tasks'];

    protected $hidden = ['password', 'remember_token'];

    private static ?bool $homeColumnCache = null;
    private static ?bool $hrColumnCache = null;
    private static ?bool $crmColumnCache = null;
    private static ?bool $tasksColumnCache = null;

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
        ];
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

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER;
    }

    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER, self::ROLE_ADMIN], true);
    }

    public function canAccessTreasury(): bool
    {
        return $this->isAdmin() || (bool) $this->can_access_treasury;
    }

    public function canAccessHome(): bool
    {
        return $this->isAdmin() || (self::hasHomeColumn() && (bool) $this->can_access_home);
    }

    public function canAccessHr(): bool
    {
        return $this->isAdmin() || (self::hasHrColumn() && (bool) $this->can_access_hr);
    }

    public function canAccessCrm(): bool
    {
        return $this->isAdmin() || (self::hasCrmColumn() && (bool) $this->can_access_crm);
    }

    public function canAccessTasks(): bool
    {
        return $this->isAdmin() || (self::hasTasksColumn() && (bool) $this->can_access_tasks);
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

        return $this->isAdmin() && $target->role === self::ROLE_USER;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER => __('سوبر ادمن'),
            self::ROLE_ADMIN => __('ادمن'),
            default          => __('مستخدم'),
        };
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
