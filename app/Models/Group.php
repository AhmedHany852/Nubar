<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    protected $fillable = ['name', 'name_en', 'description'];

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function users() { return $this->belongsToMany(User::class); }
}
