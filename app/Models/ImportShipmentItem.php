<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportShipmentItem extends Model
{
    protected $fillable = [
        'shipment_id', 'item_name', 'sku', 'hs_code',
        'quantity', 'unit', 'unit_price_fx', 'total_fx', 'weight_kg', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'quantity'      => 'float',
            'unit_price_fx' => 'float',
            'total_fx'      => 'float',
            'weight_kg'     => 'float',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(ImportShipment::class, 'shipment_id');
    }

    public function allocatedTotalLocal(ImportShipment $shipment): float
    {
        $goodsFx = (float) $shipment->goods_amount_fx;
        if ($goodsFx <= 0) {
            return round((float) $this->total_fx * (float) $shipment->exchange_rate, 2);
        }

        $ratio = (float) $this->total_fx / $goodsFx;

        return round($ratio * (float) $shipment->landed_cost_local, 2);
    }

    public function landedUnitCostLocal(ImportShipment $shipment): float
    {
        $qty = (float) $this->quantity;
        if ($qty <= 0) {
            return 0.0;
        }

        return round($this->allocatedTotalLocal($shipment) / $qty, 2);
    }
}
