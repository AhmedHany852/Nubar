<?php

namespace App\Models;

use App\Services\AccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StoredFile extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'folder_id', 'name', 'path', 'mime_type', 'extension',
        'size', 'icon_id', 'content_text', 'uploaded_by',
    ];

    public function folder()   { return $this->belongsTo(Folder::class)->withTrashed(); }
    public function icon()     { return $this->belongsTo(Icon::class); }
    public function uploader() { return $this->belongsTo(User::class, 'uploaded_by'); }

    /** الملفات اللي المستخدم يقدر يشوفها: فولدر مسموح، أو صلاحية مباشرة، أو هو الرافع */
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        $access = app(AccessService::class);

        return $query->where(function ($w) use ($access, $user) {
            $w->whereIn('folder_id', array_keys($access->folderLevels($user)))
              ->orWhereIn('id', array_keys($access->fileGrants($user)))
              ->orWhere('uploaded_by', $user->id);
        });
    }

    /** الأنواع اللي النظام يقدر يعرضها جوه الصفحة */
    public const VIEWABLE = ['pdf', 'png', 'jpg', 'jpeg', 'txt', 'csv', 'docx', 'xlsx'];

    public function isViewable(): bool
    {
        return in_array($this->extension, self::VIEWABLE, true);
    }

    /** البيانات اللي العارض (JS) محتاجها */
    public function viewerPayload(): array
    {
        return [
            'name'     => $this->name,
            'ext'      => $this->extension,
            'size'     => (int) $this->size,
            'preview'  => route('files.preview', $this),
            'raw'      => route('files.raw', $this),
            'download' => route('files.download', $this),
        ];
    }

    public static function humanSize(int|float $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        for ($i = 0; $bytes >= 1024 && $i < 4; $i++) {
            $bytes /= 1024;
        }
        return round($bytes, 1) . ' ' . $units[$i];
    }

    public function getSizeForHumansAttribute(): string
    {
        return self::humanSize($this->size);
    }
}
