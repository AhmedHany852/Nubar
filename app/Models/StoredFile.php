<?php

namespace App\Models;

use App\Services\AccessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class StoredFile extends Model
{
    use SoftDeletes;

    public const MODULE_ARCHIVE = 'archive';
    public const MODULE_TREASURY = 'treasury';
    public const MODULE_IMPORTS = 'imports';

    protected $fillable = [
        'folder_id', 'module', 'name', 'name_en', 'normalized_name', 'path', 'mime_type', 'extension',
        'size', 'icon_id', 'content_text', 'normalized_content', 'page_texts', 'uploaded_by',
    ];

    private static ?bool $moduleColumnCache = null;

    public static function hasModuleColumn(): bool
    {
        if (self::$moduleColumnCache === true) {
            return true;
        }

        try {
            if (Schema::hasColumn('stored_files', 'module')) {
                return self::$moduleColumnCache = true;
            }

            Schema::table('stored_files', function (Blueprint $table) {
                $table->string('module', 50)->default('archive')->index()->after('folder_id');
            });

            return self::$moduleColumnCache = Schema::hasColumn('stored_files', 'module');
        } catch (\Throwable) {
            return self::$moduleColumnCache = false;
        }
    }

    public function getDisplayNameAttribute(): string
    {
        if (app()->getLocale() !== 'ar' && filled($this->name_en)) {
            return (string) $this->name_en;
        }

        return (string) ($this->name ?: $this->name_en);
    }

    protected function casts(): array
    {
        return [
            'page_texts' => 'array',
        ];
    }

    public function folder()
    {
        return $this->belongsTo(Folder::class)->withTrashed();
    }

    public function icon()
    {
        return $this->belongsTo(Icon::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function scopeInModule(Builder $query, string $module = self::MODULE_ARCHIVE): Builder
    {
        if (!self::hasModuleColumn()) {
            return $module === self::MODULE_ARCHIVE ? $query : $query->whereRaw('1 = 0');
        }

        return $query->where('module', $module);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $query;
        }
        $access = app(AccessService::class);
        $hasModule = self::hasModuleColumn();
        $moduleKeys = $hasModule ? $user->accessibleNonArchiveModules() : [];

        return $query->where(function ($w) use ($access, $user, $moduleKeys) {
            $w->whereIn('folder_id', array_keys($access->folderLevels($user)))
                ->orWhereIn('id', array_keys($access->fileGrants($user)))
                ->orWhere('uploaded_by', $user->id)
                ->when(!empty($moduleKeys), fn ($q2) => $q2->orWhereIn('module', $moduleKeys));
        });
    }

    public const VIEWABLE = ['pdf', 'png', 'jpg', 'jpeg', 'webp', 'gif', 'txt', 'csv', 'docx', 'xlsx', 'xls'];

    public function isViewable(): bool
    {
        return in_array(strtolower((string) $this->extension), self::VIEWABLE, true);
    }

    public function viewerPayload(?string $searchQuery = null): array
    {
        return [
            'name'     => $this->display_name,
            'ext'      => strtolower((string) $this->extension),
            'size'     => (int) $this->size,
            'preview'  => route('files.preview', $this),
            'raw'      => route('files.raw', $this),
            'download' => route('files.download', $this),
            'search'   => $searchQuery ?? '',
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
