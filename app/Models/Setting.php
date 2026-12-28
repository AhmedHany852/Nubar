<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * Application and company configuration stored as key-value pairs.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public const DEFAULTS = [
        'app_name'           => 'ملفات الشركة',
        'app_name_en'        => 'Company Files',
        'company_logo'       => '',
        'company_email'      => '',
        'company_phone'      => '',
        'company_website'    => '',
        'company_address'    => '',
        'primary_color'      => '#4f46e5',
        'default_locale'     => 'ar',
        'search_sensitivity' => 'balanced',
        'max_upload_mb'                  => '50',
        'allowed_extensions'             => 'pdf,doc,docx,xls,xlsx,ppt,pptx,txt,csv,png,jpg,jpeg,webp,gif,zip',
        'hr_emp_insurance_pct'           => '11',
        'hr_company_insurance_pct'       => '18.75',
        'hr_income_tax_pct'              => '0',
        'hr_auto_calc_insurance'         => '1',
        'hr_work_days_per_month'         => '30',
        'hr_work_hours_per_day'          => '8',
        'hr_overtime_multiplier'         => '1.5',
        'hr_absence_deduction_multiplier'=> '1',
        'hr_late_deduction_multiplier'   => '1',
        'hr_default_annual_leave'        => '21',
        'hr_default_currency'            => 'EGP',
        'hr_default_check_in'            => '09:00',
        'hr_default_check_out'           => '17:00',
        'hr_telecom_default_mode'        => 'full',
        'hr_telecom_default_limit'       => '0',
        'hr_total_default_mode'          => 'company',
        'hr_total_default_limit'         => '0',
        'hr_lab_default_mode'            => 'full',
        'hr_lab_default_limit'           => '0',
        'crm_default_currency'           => 'EGP',
        'crm_default_tax_pct'            => '14',
        'crm_monthly_target'             => '250000',
        'crm_quote_terms'                => 'الأسعار سارية لمدة 15 يوماً من تاريخ إصدار عرض السعر.',
        'tasks_stale_days'               => '3',
        'tasks_default_due_hours'        => '48',
        'tasks_auto_progress_from_checklist' => '1',
        'imports_default_currency'       => 'USD',
        'imports_local_currency'         => 'EGP',
        'imports_default_exchange_rate'  => '50',
        'imports_default_port'           => 'ميناء الإسكندرية',
        'imports_default_incoterm'       => 'CIF',
    ];

    public const COLOR_PRESETS = [
        '#4f46e5' => 'Indigo',
        '#2563eb' => 'Royal Blue',
        '#0f766e' => 'Teal',
        '#059669' => 'Emerald',
        '#d97706' => 'Amber',
        '#dc2626' => 'Crimson',
        '#7c3aed' => 'Violet',
        '#1e293b' => 'Slate',
    ];

    public const FORBIDDEN_EXTENSIONS = [
        'php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'exe', 'sh', 'bat', 'cmd', 'msi', 'jar',
    ];

    private static function cached(): array
    {
        try {
            return Cache::rememberForever('dms.settings', fn () => static::query()->pluck('value', 'key')->all());
        } catch (\Throwable) {
            return [];
        }
    }

    public static function read(string $key, mixed $default = null): mixed
    {
        $value = static::cached()[$key] ?? null;
        if ($value === '' || $value === null) {
            return $default ?? (self::DEFAULTS[$key] ?? null);
        }

        return $value;
    }

    public static function write(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => (string) ($value ?? '')]);
        Cache::forget('dms.settings');
    }

    public static function appName(?string $locale = null): string
    {
        $locale ??= app()->getLocale();
        $ar = (string) static::read('app_name', self::DEFAULTS['app_name']);
        if ($locale !== 'ar') {
            $en = trim((string) (static::cached()['app_name_en'] ?? ''));
            if ($en !== '') {
                return $en;
            }
        }

        return $ar;
    }

    public static function logoUrl(): ?string
    {
        $path = ltrim(str_replace('\\', '/', trim((string) (static::cached()['company_logo'] ?? ''))), '/');
        if ($path === '' || !Storage::disk('public')->exists($path)) {
            return null;
        }

        return '/media/' . $path;
    }

    public static function primaryColor(): string
    {
        $color = (string) static::read('primary_color', self::DEFAULTS['primary_color']);
        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : self::DEFAULTS['primary_color'];
    }

    public static function primaryHoverColor(): string
    {
        $hex = ltrim(self::primaryColor(), '#');
        $r = max(0, hexdec(substr($hex, 0, 2)) - 20);
        $g = max(0, hexdec(substr($hex, 2, 2)) - 20);
        $b = max(0, hexdec(substr($hex, 4, 2)) - 20);

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }

    public static function defaultLocale(): string
    {
        return (string) static::read('default_locale', 'ar');
    }

    public static function searchSensitivity(): string
    {
        $mode = (string) static::read('search_sensitivity', 'balanced');
        return in_array($mode, ['exact', 'balanced', 'fuzzy'], true) ? $mode : 'balanced';
    }

    public static function maxUploadMb(): int
    {
        return max(1, (int) static::read('max_upload_mb', 50));
    }

    public static function allowedExtensions(): array
    {
        $list = array_filter(array_map('trim', explode(',', strtolower((string) static::read('allowed_extensions')))));
        return array_values(array_diff(array_unique($list), self::FORBIDDEN_EXTENSIONS));
    }

    public static function hrConfig(): array
    {
        return [
            'emp_insurance_pct'            => (float) static::read('hr_emp_insurance_pct', 11),
            'company_insurance_pct'        => (float) static::read('hr_company_insurance_pct', 18.75),
            'income_tax_pct'               => (float) static::read('hr_income_tax_pct', 0),
            'auto_calc_insurance'          => (string) static::read('hr_auto_calc_insurance', '1') === '1',
            'work_days_per_month'          => max(1.0, (float) static::read('hr_work_days_per_month', 30)),
            'work_hours_per_day'           => max(1.0, (float) static::read('hr_work_hours_per_day', 8)),
            'overtime_multiplier'          => max(0.0, (float) static::read('hr_overtime_multiplier', 1.5)),
            'absence_deduction_multiplier' => max(0.0, (float) static::read('hr_absence_deduction_multiplier', 1)),
            'late_deduction_multiplier'    => max(0.0, (float) static::read('hr_late_deduction_multiplier', 1)),
            'default_annual_leave'         => max(0, (int) static::read('hr_default_annual_leave', 21)),
            'default_currency'             => strtoupper((string) static::read('hr_default_currency', 'EGP')),
            'default_check_in'             => (string) static::read('hr_default_check_in', '09:00'),
            'default_check_out'            => (string) static::read('hr_default_check_out', '17:00'),
            'telecom_default_mode'         => in_array(static::read('hr_telecom_default_mode', 'full'), ['company', 'full', 'excess', 'fixed_employee', 'percentage'], true)
                ? (string) static::read('hr_telecom_default_mode', 'full')
                : 'full',
            'telecom_default_limit'        => max(0.0, (float) static::read('hr_telecom_default_limit', 0)),
            'total_default_mode'           => in_array(static::read('hr_total_default_mode', 'company'), ['company', 'full', 'excess', 'fixed_employee', 'percentage'], true)
                ? (string) static::read('hr_total_default_mode', 'company')
                : 'company',
            'total_default_limit'          => max(0.0, (float) static::read('hr_total_default_limit', 0)),
            'lab_default_mode'             => in_array(static::read('hr_lab_default_mode', 'full'), ['company', 'full', 'excess', 'fixed_employee', 'percentage'], true)
                ? (string) static::read('hr_lab_default_mode', 'full')
                : 'full',
            'lab_default_limit'            => max(0.0, (float) static::read('hr_lab_default_limit', 0)),
        ];
    }

    public static function crmConfig(): array
    {
        return [
            'default_currency' => strtoupper((string) static::read('crm_default_currency', 'EGP')),
            'default_tax_pct'  => max(0.0, (float) static::read('crm_default_tax_pct', 14)),
            'monthly_target'   => max(0.0, (float) static::read('crm_monthly_target', 250000)),
            'quote_terms'      => (string) static::read('crm_quote_terms', self::DEFAULTS['crm_quote_terms']),
        ];
    }

    public static function tasksConfig(): array
    {
        return [
            'stale_days'                   => max(1, (int) static::read('tasks_stale_days', 3)),
            'default_due_hours'            => max(1, (int) static::read('tasks_default_due_hours', 48)),
            'auto_progress_from_checklist' => (string) static::read('tasks_auto_progress_from_checklist', '1') === '1',
        ];
    }

    public static function importsConfig(): array
    {
        return [
            'default_currency'      => strtoupper((string) static::read('imports_default_currency', 'USD')),
            'local_currency'        => strtoupper((string) static::read('imports_local_currency', 'EGP')),
            'default_exchange_rate' => max(0.0001, (float) static::read('imports_default_exchange_rate', 50)),
            'default_port'          => (string) static::read('imports_default_port', 'ميناء الإسكندرية'),
            'default_incoterm'      => strtoupper((string) static::read('imports_default_incoterm', 'CIF')),
        ];
    }
}
