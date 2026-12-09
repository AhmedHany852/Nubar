<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CrmProduct extends Model
{
    protected $fillable = [
        'sku', 'name', 'name_en', 'category', 'unit',
        'unit_price', 'tax_rate', 'is_active', 'description', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'tax_rate'   => 'decimal:2',
            'is_active'  => 'boolean',
        ];
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return $this->name_en;
        }

        return $this->name;
    }
}
