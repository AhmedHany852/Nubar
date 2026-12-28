<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class ImportBankDocument extends Model
{
    use SoftDeletes;

    public const DOC_TYPES = [
        'form4'             => 'نموذج 4 (Form 4)',
        'lc_opening'        => 'فتح اعتماد مستندي (L/C Opening)',
        'cad_collection'    => 'تحصيل مستندي (CAD)',
        'swift_transfer'    => 'تحويل بنكي دولي (SWIFT / TT)',
        'fx_funding'        => 'تدبير عملة أجنبية',
        'bank_endorsement'  => 'تظهير مستندات الشحن (Bank Endorsement)',
        'lg_guarantee'      => 'خطاب ضمان بنكي (L/G)',
        'bank_debit_advice' => 'إشعار خصم ومصاريف بنكية',
        'other'             => 'مستند بنكي آخر',
    ];

    public const PAYMENT_METHODS = [
        'LC'           => 'اعتماد مستندي (L/C)',
        'CAD'          => 'تحصيل مستندي (CAD)',
        'TT'           => 'تحويل بنكي (TT / SWIFT)',
        'Advance'      => 'دفعة مقدمة (Advance)',
        'Open Account' => 'حساب مفتوح / تسهيلات',
    ];

    public const STATUSES = [
        'draft'        => 'مسودة / قيد التجهيز',
        'submitted'    => 'مقدّم للبنك',
        'under_review' => 'قيد المراجعة / التدبير',
        'approved'     => 'معتمد / مفتوح',
        'endorsed'     => 'تم التظهير والاستلام',
        'settled'      => 'مسدّد بالكامل',
        'cancelled'    => 'ملغى',
    ];

    protected $fillable = [
        'doc_code', 'shipment_id', 'supplier_id', 'doc_type', 'payment_method', 'status',
        'bank_name', 'branch_name', 'reference_no', 'currency', 'amount_fx',
        'exchange_rate', 'amount_local', 'bank_fees_local', 'issue_date', 'expiry_date',
        'settlement_date', 'file_name', 'file_path', 'file_mime', 'file_size',
        'treasury_sheet_id', 'treasury_line_id', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount_fx'       => 'float',
            'exchange_rate'   => 'float',
            'amount_local'    => 'float',
            'bank_fees_local' => 'float',
            'issue_date'      => 'date',
            'expiry_date'     => 'date',
            'settlement_date' => 'date',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(ImportShipment::class, 'shipment_id')->withTrashed();
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ImportSupplier::class, 'supplier_id')->withTrashed();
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

    public function getFileSizeForHumansAttribute(): string
    {
        return StoredFile::humanSize((int) $this->file_size);
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (!$this->expiry_date || in_array($this->status, ['settled', 'endorsed', 'cancelled'], true)) {
            return false;
        }

        return $this->expiry_date->lessThanOrEqualTo(now()->addDays(14));
    }

    public function getIsExpiredAttribute(): bool
    {
        if (!$this->expiry_date || in_array($this->status, ['settled', 'endorsed', 'cancelled'], true)) {
            return false;
        }

        return $this->expiry_date->isPast();
    }

    public static function statusBadgeClass(string $status): string
    {
        return match ($status) {
            'draft'        => 'bg-slate-100 text-slate-700',
            'submitted'    => 'bg-sky-50 text-sky-700',
            'under_review' => 'bg-amber-50 text-amber-800',
            'approved'     => 'bg-indigo-50 text-indigo-700',
            'endorsed'     => 'bg-teal-50 text-teal-700',
            'settled'      => 'bg-emerald-50 text-emerald-700',
            'cancelled'    => 'bg-rose-50 text-rose-700',
            default        => 'bg-slate-100 text-slate-700',
        };
    }

    public static function nextCode(): string
    {
        $year = now()->format('Y');
        $lastId = (int) (static::withTrashed()->max('id') ?? 0) + 1;

        return 'BNK-' . $year . '-' . str_pad((string) $lastId, 4, '0', STR_PAD_LEFT);
    }
}
