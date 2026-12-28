<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Logical cashbook ledger sheet grouping treasury journal lines.
 */
class TreasurySheet extends Model
{
    public const TYPE_MAIN = 'main';
    public const TYPE_SUB = 'sub';

    public const TYPES = [
        self::TYPE_MAIN => 'خزنة رئيسية',
        self::TYPE_SUB  => 'خزنة فرعية',
    ];

    protected $fillable = [
        'title',
        'title_en',
        'sheet_type',
        'parent_sheet_id',
        'custodian_user_id',
        'sector',
        'sector_head_user_id',
        'sector_head_name',
        'sector_manager_user_ids',
        'sector_managers',
        'opening_balance',
        'currency',
        'status',
        'created_by',
    ];

    public function getDisplayTitleAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->title_en)) {
            return (string) $this->title_en;
        }

        return (string) ($this->title ?: $this->title_en);
    }

    public function isSub(): bool
    {
        return $this->sheet_type === self::TYPE_SUB;
    }

    public function isMain(): bool
    {
        return !$this->isSub();
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->sheet_type ?? self::TYPE_MAIN] ?? 'خزنة رئيسية');
    }

    protected function casts(): array
    {
        return [
            'opening_balance'         => 'decimal:2',
            'sector_manager_user_ids' => 'array',
            'sector_managers'         => 'array',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(TreasuryLine::class, 'sheet_id');
    }

    public function parentSheet(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_sheet_id');
    }

    public function subSheets(): HasMany
    {
        return $this->hasMany(self::class, 'parent_sheet_id');
    }

    public function custodian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'custodian_user_id');
    }

    public function sectorHead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sector_head_user_id');
    }

    public function getSectorManagersListAttribute(): array
    {
        $items = is_array($this->sector_managers) ? $this->sector_managers : [];

        return array_values(array_unique(array_filter(array_map(
            static fn ($item) => trim((string) $item),
            $items
        ), static fn ($item) => $item !== '')));
    }

    /**
     * Resolves effective sector routing data, preferring sheet-level overrides and falling back to sector defaults.
     */
    public function resolveEffectiveSectorRouting(?array $leadersByKey = null): array
    {
        $sector = trim((string) ($this->sector ?? ''));
        $sectorKey = mb_strtolower($sector, 'UTF-8');

        $leader = null;
        if ($sector !== '') {
            if ($leadersByKey !== null) {
                $leader = $leadersByKey[$sectorKey] ?? null;
            } else {
                $leader = TreasurySectorLeader::findBySector($sector);
            }
        }

        $headUserId = $this->sector_head_user_id ?: $leader?->head_user_id;
        $headName = trim((string) ($this->sector_head_name ?: $this->sectorHead?->display_label_with_title ?: $leader?->display_head_name ?: ''));

        $sheetManagers = $this->sector_managers_list;
        $sheetManagerIds = is_array($this->sector_manager_user_ids)
            ? array_values(array_filter(array_map('intval', $this->sector_manager_user_ids)))
            : [];

        $managers = $sheetManagers ?: ($leader?->managers_list ?? []);
        $managerIds = $sheetManagerIds ?: (is_array($leader?->manager_user_ids)
            ? array_values(array_filter(array_map('intval', $leader->manager_user_ids)))
            : []);

        return [
            'sector'           => $sector,
            'head_user_id'     => $headUserId ? (int) $headUserId : null,
            'head_name'        => $headName,
            'manager_user_ids' => $managerIds,
            'managers'         => $managers,
            'managers_text'    => implode('، ', $managers),
        ];
    }

    public function issuedCustodies(): HasMany
    {
        return $this->hasMany(TreasuryCustody::class, 'source_sheet_id');
    }

    public function receivedCustodies(): HasMany
    {
        return $this->hasMany(TreasuryCustody::class, 'target_sheet_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
