<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportShipment extends Model
{
    use SoftDeletes;

    public const STAGES = [
        'contracted'        => 'تعاقد / اعتماد',
        'production'        => 'تحت التجهيز والإنتاج',
        'shipped'           => 'تم الشحن (في البحر/الجو)',
        'arrived_port'      => 'وصل الميناء',
        'customs_clearance' => 'قيد التخليص الجمركي',
        'released'          => 'إفراج جمركي',
        'received'          => 'تم الاستلام بالمخزن',
        'cancelled'         => 'ملغاة',
    ];

    public const ACTIVE_STAGES = [
        'contracted', 'production', 'shipped', 'arrived_port', 'customs_clearance', 'released',
    ];

    public const MODES = [
        'sea'  => 'شحن بحري',
        'air'  => 'شحن جوي',
        'land' => 'شحن بري',
    ];

    public const CARGO_CATEGORIES = [
        'ups_units'   => 'أجهزة UPS كاملة',
        'batteries'   => 'بطاريات (VRLA / Lithium)',
        'spare_parts' => 'قطع غيار وبورد',
        'accessories' => 'ملحقات وكابينات / استابلايزر',
        'mixed'       => 'شحنة مجمعة (أجهزة + بطاريات)',
        'other'       => 'أخرى',
    ];

    public const INCOTERMS = ['FOB', 'CIF', 'EXW', 'CFR', 'FCA', 'DAP', 'DDP'];

    public const CURRENCIES = ['USD', 'EUR', 'CNY', 'GBP', 'AED', 'SAR', 'EGP'];

    protected $fillable = [
        'shipment_code', 'title', 'brand_name', 'cargo_category', 'supplier_id', 'folder_id', 'stage', 'shipping_mode', 'incoterm',
        'origin_country', 'origin_port', 'destination_port', 'shipping_line',
        'bl_number', 'container_number', 'container_type',
        'customs_declaration_no', 'acid_number', 'customs_broker',
        'currency', 'exchange_rate', 'goods_amount_fx',
        'freight_amount_local', 'insurance_amount_local', 'customs_duty_amount',
        'clearance_fees_amount', 'inland_transport_amount', 'other_costs_amount',
        'landed_cost_local', 'order_date', 'etd_date', 'expected_arrival_date',
        'actual_arrival_date', 'customs_release_date', 'received_date',
        'assigned_to', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'exchange_rate'           => 'float',
            'goods_amount_fx'         => 'float',
            'freight_amount_local'    => 'float',
            'insurance_amount_local'  => 'float',
            'customs_duty_amount'     => 'float',
            'clearance_fees_amount'   => 'float',
            'inland_transport_amount' => 'float',
            'other_costs_amount'      => 'float',
            'landed_cost_local'       => 'float',
            'order_date'              => 'date',
            'etd_date'                => 'date',
            'expected_arrival_date'   => 'date',
            'actual_arrival_date'     => 'date',
            'customs_release_date'    => 'date',
            'received_date'           => 'date',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ImportSupplier::class, 'supplier_id')->withTrashed();
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(Folder::class)->withTrashed();
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(ImportShipmentItem::class, 'shipment_id');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(ImportShipmentCost::class, 'shipment_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ImportShipmentAttachment::class, 'shipment_id');
    }

    public function bankDocuments(): HasMany
    {
        return $this->hasMany(ImportBankDocument::class, 'shipment_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('stage', self::ACTIVE_STAGES);
    }

    public function getGoodsAmountLocalAttribute(): float
    {
        return round((float) $this->goods_amount_fx * max(0.0001, (float) $this->exchange_rate), 2);
    }

    public function getTotalChargesLocalAttribute(): float
    {
        return round(
            (float) $this->freight_amount_local
            + (float) $this->insurance_amount_local
            + (float) $this->customs_duty_amount
            + (float) $this->clearance_fees_amount
            + (float) $this->inland_transport_amount
            + (float) $this->other_costs_amount,
            2
        );
    }

    public function getIsDelayedAttribute(): bool
    {
        if (in_array($this->stage, ['received', 'cancelled'], true) || !$this->expected_arrival_date) {
            return false;
        }

        return $this->expected_arrival_date->isPast() && !$this->actual_arrival_date;
    }

    public function recalculateLandedCost(bool $syncGoodsFromItems = false): void
    {
        if ($syncGoodsFromItems) {
            $itemsSum = (float) $this->items()->sum('total_fx');
            if ($itemsSum > 0 || $this->items()->exists()) {
                $this->goods_amount_fx = round($itemsSum, 2);
            }
        }

        $goodsLocal = round((float) $this->goods_amount_fx * max(0.0001, (float) $this->exchange_rate), 2);
        $charges = (float) $this->freight_amount_local
            + (float) $this->insurance_amount_local
            + (float) $this->customs_duty_amount
            + (float) $this->clearance_fees_amount
            + (float) $this->inland_transport_amount
            + (float) $this->other_costs_amount;

        $this->landed_cost_local = round($goodsLocal + $charges, 2);
        $this->save();
    }

    public static function stageBadgeClass(string $stage): string
    {
        return match ($stage) {
            'contracted'        => 'bg-slate-100 text-slate-700',
            'production'        => 'bg-violet-50 text-violet-700',
            'shipped'           => 'bg-sky-50 text-sky-700',
            'arrived_port'      => 'bg-indigo-50 text-indigo-700',
            'customs_clearance' => 'bg-amber-50 text-amber-800',
            'released'          => 'bg-teal-50 text-teal-700',
            'received'          => 'bg-emerald-50 text-emerald-700',
            'cancelled'         => 'bg-rose-50 text-rose-700',
            default             => 'bg-slate-100 text-slate-700',
        };
    }

    public static function modeIcon(string $mode): string
    {
        return match ($mode) {
            'air'  => '✈️',
            'land' => '🚛',
            default => '🚢',
        };
    }

    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $lastId = (int) (static::withTrashed()->max('id') ?? 0) + 1;

        return 'IMP-' . $year . '-' . str_pad((string) $lastId, 4, '0', STR_PAD_LEFT);
    }
}
