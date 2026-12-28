<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportSupplier extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code', 'name', 'name_en', 'country', 'currency',
        'contact_person', 'phone', 'email', 'website', 'address',
        'bank_details', 'notes', 'is_active', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    public function shipments(): HasMany
    {
        return $this->hasMany(ImportShipment::class, 'supplier_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public static function nextCode(): string
    {
        $lastId = (int) (static::withTrashed()->max('id') ?? 0) + 1;

        return 'SUP-' . str_pad((string) $lastId, 4, '0', STR_PAD_LEFT);
    }
}
