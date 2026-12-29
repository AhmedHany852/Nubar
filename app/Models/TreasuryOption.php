<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dynamic dropdown option managed from the dashboard for treasury entries.
 */
class TreasuryOption extends Model
{
    public const CATEGORIES = [
        'nubar_party'    => 'جهة صرف/استلام نوبار',
        'client_party'   => 'جهة صرف/استلام العميل',
        'account_name'   => 'اسم الحساب',
        'payment_method' => 'طريقة الدفع',
        'routing'        => 'التوجيه',
        'sector'         => 'القطاع',
        'management'     => 'الإدارة',
        'department'     => 'القسم',
        'expense_item'   => 'البند',
    ];

    public const REQUIRED_LIST_CATEGORIES = [
        'nubar_party',
        'client_party',
        'account_name',
        'payment_method',
    ];

    protected $fillable = ['category', 'label', 'label_en', 'is_active', 'sort_order'];

    public function getDisplayLabelAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->label_en)) {
            return (string) $this->label_en;
        }

        return (string) ($this->label ?: $this->label_en);
    }

    protected function casts(): array
    {
        return [
            'is_active'  => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeCategory(Builder $query, string $category): Builder
    {
        return $query->where('category', $category)->orderBy('sort_order')->orderBy('label');
    }
}
