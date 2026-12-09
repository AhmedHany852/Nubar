<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Icon extends Model
{
    protected $fillable = ['name', 'name_en', 'image_path', 'is_custom', 'created_by'];

    protected $casts = ['is_custom' => 'boolean'];

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function getUrlAttribute(): string
    {
        $clean = ltrim(str_replace('\\', '/', (string) $this->image_path), '/');
        return '/media/' . $clean;
    }

    public function files()
    {
        return $this->hasMany(StoredFile::class);
    }

    public function folders()
    {
        return $this->hasMany(Folder::class);
    }
}
