<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Default sector head and sector managers responsible for routing sub-treasury custodies.
 */
class TreasurySectorLeader extends Model
{
    protected $fillable = [
        'sector_name',
        'head_user_id',
        'head_name',
        'manager_user_ids',
        'managers',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'manager_user_ids' => 'array',
            'managers'         => 'array',
        ];
    }

    public function headUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'head_user_id');
    }

    public function getDisplayHeadNameAttribute(): string
    {
        return trim((string) ($this->head_name ?: $this->headUser?->display_label_with_title ?: ''));
    }

    public function getManagersListAttribute(): array
    {
        $items = is_array($this->managers) ? $this->managers : [];

        return array_values(array_unique(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            $items
        ), static fn ($item) => $item !== '')));
    }

    public function getManagersDisplayAttribute(): string
    {
        return implode('، ', $this->managers_list);
    }

    public static function parseNamesList(?string $raw): array
    {
        if (!filled($raw)) {
            return [];
        }

        $parts = preg_split('/[,،;\n\r]+/u', (string) $raw) ?: [];

        return array_values(array_unique(array_filter(array_map(
            static fn ($part) => mb_substr(trim((string) $part), 0, 150),
            $parts
        ), static fn ($part) => $part !== '')));
    }

    public static function findBySector(?string $sector): ?self
    {
        $clean = trim((string) $sector);
        if ($clean === '') {
            return null;
        }

        return static::with('headUser')
            ->whereRaw('LOWER(TRIM(sector_name)) = ?', [mb_strtolower($clean, 'UTF-8')])
            ->first();
    }
}
