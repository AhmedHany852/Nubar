<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Supported interface language definition.
 */
class Language extends Model
{
    protected $fillable = ['code', 'name', 'direction', 'is_active', 'is_default', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'is_default' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'language_code', 'code');
    }

    public function isCore(): bool
    {
        return in_array($this->code, ['ar', 'en'], true);
    }
}
