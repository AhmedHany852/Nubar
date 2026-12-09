<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Document attachment linked to a treasury line (supports PDF, Word, Excel, CSV, and images).
 */
class TreasuryAttachment extends Model
{
    public const KIND_TREASURY_DOC = 'treasury_doc';
    public const KIND_RECEIVED_DOC = 'received_doc';

    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'png', 'jpg', 'jpeg', 'webp', 'gif',
    ];

    public const VIEWABLE_EXTENSIONS = [
        'pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'txt', 'csv', 'docx', 'xlsx', 'xls',
    ];

    protected $fillable = [
        'treasury_line_id',
        'kind',
        'original_name',
        'path',
        'mime_type',
        'extension',
        'size',
        'uploaded_by',
    ];

    public function line(): BelongsTo
    {
        return $this->belongsTo(TreasuryLine::class, 'treasury_line_id');
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isViewable(): bool
    {
        return in_array(strtolower((string) $this->extension), self::VIEWABLE_EXTENSIONS, true);
    }

    public function viewerPayload(): array
    {
        return [
            'name'     => $this->original_name,
            'ext'      => strtolower((string) $this->extension),
            'size'     => (int) $this->size,
            'preview'  => route('treasury.attachments.preview', $this),
            'raw'      => route('treasury.attachments.raw', $this),
            'download' => route('treasury.attachments.download', $this),
            'search'   => '',
        ];
    }

    public function getSizeForHumansAttribute(): string
    {
        return StoredFile::humanSize($this->size);
    }
}
