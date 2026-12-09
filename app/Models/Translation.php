<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Dynamic translation string override stored per language code.
 */
class Translation extends Model
{
    protected $fillable = ['language_code', 'key', 'key_hash', 'value', 'is_custom'];

    protected function casts(): array
    {
        return [
            'is_custom' => 'boolean',
        ];
    }

    public static function hashKey(string $key): string
    {
        return hash('sha256', $key);
    }
}
