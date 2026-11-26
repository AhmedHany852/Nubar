<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_SUPER = 'super_admin';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_USER  = 'user';

    protected $fillable = ['name', 'email', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at'     => 'datetime',
            'password'          => 'hashed',
            'is_active'         => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER;
    }

    /** ادمن أو سوبر ادمن: بيشوفوا كل الملفات */
    public function isAdmin(): bool
    {
        return in_array($this->role, [self::ROLE_SUPER, self::ROLE_ADMIN], true);
    }

    /** السوبر يدير الكل. الادمن يدير المستخدمين العاديين بس. */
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
            self::ROLE_SUPER => 'سوبر ادمن',
            self::ROLE_ADMIN => 'ادمن',
            default          => 'مستخدم',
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
}
