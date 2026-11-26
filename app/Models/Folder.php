<?php

namespace App\Models;

use App\Services\AccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Folder extends Model
{
    use SoftDeletes;

    protected $fillable = ['parent_id', 'name', 'icon_id', 'created_by'];

    public function parent()   { return $this->belongsTo(Folder::class, 'parent_id'); }
    public function children() { return $this->hasMany(Folder::class, 'parent_id'); }
    public function files()    { return $this->hasMany(StoredFile::class); }
    public function icon()     { return $this->belongsTo(Icon::class); }
    public function creator()  { return $this->belongsTo(User::class, 'created_by'); }

    /** الفولدرات اللي المستخدم يقدر يشوفها (الادمن يشوف الكل) */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        return $query->whereIn('id', array_keys(app(AccessService::class)->folderLevels($user)));
    }

    /** المسار الكامل للـ Breadcrumb */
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
}
