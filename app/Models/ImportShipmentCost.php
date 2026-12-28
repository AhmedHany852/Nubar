<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportShipmentCost extends Model
{
    public const COST_TYPES = [
        'goods_payment' => 'دفعة للمورد (قيمة بضاعة)',
        'freight'       => 'نولون وشحن دولي',
        'customs'       => 'جمارك وضرائب ورسوم',
        'clearance'     => 'أتعاب تخليص جمركي وأرضيات',
        'insurance'     => 'تأمين بحري / جوي',
        'transport'     => 'نقل داخلي للمخزن',
        'other'         => 'مصروفات أخرى',
    ];

    protected $fillable = [
        'shipment_id', 'cost_type', 'description', 'cost_date',
        'currency', 'amount_fx', 'exchange_rate', 'amount_local',
        'treasury_sheet_id', 'treasury_line_id', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'cost_date'     => 'date',
            'amount_fx'     => 'float',
            'exchange_rate' => 'float',
            'amount_local'  => 'float',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(ImportShipment::class, 'shipment_id');
    }

    public function treasurySheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'treasury_sheet_id');
    }

    public function treasuryLine(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'treasury_line_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
