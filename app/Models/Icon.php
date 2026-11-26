<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Icon extends Model
{
    protected $fillable = ['name', 'image_path', 'is_custom', 'created_by'];

    protected $casts = ['is_custom' => 'boolean'];

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->image_path);
    }

    public function files()   { return $this->hasMany(StoredFile::class); }
    public function folders() { return $this->hasMany(Folder::class); }
}
