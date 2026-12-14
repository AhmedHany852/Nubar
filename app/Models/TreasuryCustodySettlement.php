<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Single expense settlement or cash return entry against a treasury custody.
 */
class TreasuryCustodySettlement extends Model
{
    public const TYPE_EXPENSE = 'expense';
    public const TYPE_CASH_RETURN = 'cash_return';

    public const TYPES = [
        self::TYPE_EXPENSE     => 'تسوية بفواتير ومصروفات',
        self::TYPE_CASH_RETURN => 'رد مبلغ نقدي للخزنة',
    ];

    protected $fillable = [
        'custody_id',
        'settlement_date',
        'settlement_type',
        'amount',
        'target_sheet_id',
        'document_number',
        'description',
        'notes',
        'attachment_path',
        'attachment_name',
        'treasury_line_id',
        'counter_line_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'settlement_date' => 'date',
            'amount'          => 'decimal:2',
        ];
    }

    public function custody(): BelongsTo
    {
        return $this->belongsTo(TreasuryCustody::class, 'custody_id');
    }

    public function targetSheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'target_sheet_id');
    }

    public function treasuryLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'treasury_line_id');
    }

    public function counterLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'counter_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
