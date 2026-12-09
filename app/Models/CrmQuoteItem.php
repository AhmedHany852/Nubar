<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CrmQuoteItem extends Model
{
    protected $fillable = [
        'quote_id', 'product_id', 'item_name', 'description',
        'qty', 'unit_price', 'discount_pct', 'tax_pct',
        'line_total', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'qty'          => 'decimal:2',
            'unit_price'   => 'decimal:2',
            'discount_pct' => 'decimal:2',
            'tax_pct'      => 'decimal:2',
            'line_total'   => 'decimal:2',
            'sort_order'   => 'integer',
        ];
    }

    public function quote(): BelongsTo
    {
        return $this->belongsTo(CrmQuote::class, 'quote_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(CrmProduct::class, 'product_id');
    }
}
