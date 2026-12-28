<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportShipmentAttachment extends Model
{
    public const KINDS = [
        'proforma'              => 'فاتورة مبدئية (Proforma)',
        'commercial_invoice'    => 'فاتورة تجارية (Commercial Invoice)',
        'packing_list'          => 'قائمة التعبئة (Packing List)',
        'bill_of_lading'        => 'بوليصة الشحن (B/L - AWB)',
        'eur1'                  => 'شهادة يورو 1 (EUR.1)',
        'certificate_of_origin' => 'شهادة المنشأ',
        'customs_declaration'   => 'الشهادة / البيان الجمركي',
        'bank_form4'            => 'نموذج 4 / مستندات بنكية',
        'fat_test'              => 'تقرير اختبار المصنع (FAT / CE)',
        'inspection'            => 'شهادة فحص / جودة',
        'other'                 => 'مستند آخر',
    ];

    protected $fillable = [
        'shipment_id', 'kind', 'original_name', 'path',
        'mime_type', 'extension', 'size', 'notes', 'uploaded_by',
    ];

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(ImportShipment::class, 'shipment_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function getSizeForHumansAttribute(): string
    {
        return StoredFile::humanSize((int) $this->size);
    }
}
