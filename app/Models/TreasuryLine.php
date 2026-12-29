<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Single daily treasury ledger entry (row-by-row ERP journal line).
 */
class TreasuryLine extends Model
{
    use SoftDeletes;

    public const INVOICE_APPROVED = 'approved';
    public const INVOICE_UNAPPROVED = 'unapproved';

    public const INVOICE_STATUSES = [
        self::INVOICE_APPROVED   => 'فاتورة معتمدة',
        self::INVOICE_UNAPPROVED => 'فاتورة غير معتمدة',
    ];

    protected $fillable = [
        'sheet_id',
        'custody_id',
        'entry_date',
        'routing',
        'statement',
        'sector',
        'management',
        'department',
        'expense_item',
        'responsible_name',
        'executor_name',
        'receiver_name',
        'extra_details',
        'document_number',
        'invoice_status',
        'incoming_amount',
        'outgoing_amount',
        'approved_amount',
        'unapproved_amount',
        'nubar_party_id',
        'nubar_party_label',
        'client_party_id',
        'client_party_label',
        'account_name_id',
        'account_name_label',
        'payment_method_id',
        'payment_method_label',
        'notes',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'entry_date'        => 'date',
            'incoming_amount'   => 'decimal:2',
            'outgoing_amount'   => 'decimal:2',
            'approved_amount'   => 'decimal:2',
            'unapproved_amount' => 'decimal:2',
        ];
    }

    public function sheet(): BelongsTo
    {
        return $this->belongsTo(TreasurySheet::class, 'sheet_id');
    }

    public function custody(): BelongsTo
    {
        return $this->belongsTo(TreasuryCustody::class, 'custody_id');
    }

    public function isApprovedInvoice(): bool
    {
        return ($this->invoice_status ?? self::INVOICE_APPROVED) === self::INVOICE_APPROVED;
    }

    public function invoiceStatusLabel(): string
    {
        return __(self::INVOICE_STATUSES[$this->invoice_status ?? self::INVOICE_APPROVED] ?? 'فاتورة معتمدة');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TreasuryAttachment::class, 'treasury_line_id');
    }

    public function treasuryDocs(): HasMany
    {
        return $this->attachments()->where('kind', TreasuryAttachment::KIND_TREASURY_DOC);
    }

    public function receivedDocs(): HasMany
    {
        return $this->attachments()->where('kind', TreasuryAttachment::KIND_RECEIVED_DOC);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function nubarParty(): BelongsTo
    {
        return $this->belongsTo(TreasuryOption::class, 'nubar_party_id');
    }

    public function clientParty(): BelongsTo
    {
        return $this->belongsTo(TreasuryOption::class, 'client_party_id');
    }

    public function accountOption(): BelongsTo
    {
        return $this->belongsTo(TreasuryOption::class, 'account_name_id');
    }

    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(TreasuryOption::class, 'payment_method_id');
    }
}
