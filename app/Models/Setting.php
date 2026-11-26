<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'app_name'           => 'ملفات الشركة',
        'max_upload_mb'      => '50',
        'allowed_extensions' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg,zip',
    ];

    /** امتدادات ممنوعة مهما كانت الإعدادات (أمان) */
    public const FORBIDDEN_EXTENSIONS = [
        'php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'exe', 'sh', 'bat', 'cmd', 'msi', 'jar',
    ];

    private static function cached(): array
    {
        return Cache::rememberForever('dms.settings', fn () => static::query()->pluck('value', 'key')->all());
    }

    public static function read(string $key, mixed $default = null): mixed
    {
        $value = static::cached()[$key] ?? null;

        return $value ?? $default ?? (self::DEFAULTS[$key] ?? null);
    }

    public static function write(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) $value]);
        Cache::forget('dms.settings');
    }

    public static function appName(): string
    {
        return (string) static::read('app_name');
    }

    public static function maxUploadMb(): int
    {
        return max(1, (int) static::read('max_upload_mb'));
    }

    public static function allowedExtensions(): array
    {
        $list = array_filter(array_map('trim', explode(',', strtolower((string) static::read('allowed_extensions')))));

        return array_values(array_diff(array_unique($list), self::FORBIDDEN_EXTENSIONS));
    }
}
