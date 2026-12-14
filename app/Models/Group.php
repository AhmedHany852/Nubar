<?php

namespace App\Models;

use App\Services\PermissionCatalog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class Group extends Model
{
    private static ?bool $permissionsColumnCache = null;

    protected $fillable = ['name', 'name_en', 'description', 'permissions'];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
        ];
    }

    public static function hasPermissionsColumn(): bool
    {
        if (self::$permissionsColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('groups', 'permissions')) {
                return self::$permissionsColumnCache = true;
            }

            Schema::table('groups', function (Blueprint $table) {
                $table->json('permissions')->nullable()->after('description');
            });

            return self::$permissionsColumnCache = Schema::hasColumn('groups', 'permissions');
        } catch (\Throwable) {
            return self::$permissionsColumnCache = false;
        }
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function moduleSummary(): array
    {
        return PermissionCatalog::summarizeModules((array) ($this->permissions ?? []));
    }

    public function users()
    {
        return $this->belongsToMany(User::class);
    }
}
