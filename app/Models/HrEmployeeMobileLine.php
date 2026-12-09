<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HrEmployeeMobileLine extends Model
{
    public const CATEGORIES = [
        'telecom'    => 'خط موبيل',
        'total_card' => 'كارت توتال / وقود',
    ];

    public const CARRIERS = [
        'etisalat' => 'اتصالات (e&)',
        'vodafone' => 'فودافون',
        'orange'   => 'أورنج',
        'we'       => 'وي (WE)',
        'total'    => 'توتال إنرجيز (Total)',
        'other'    => 'أخرى',
    ];

    public const TELECOM_CARRIERS = [
        'etisalat' => 'اتصالات (e&)',
        'vodafone' => 'فودافون',
        'orange'   => 'أورنج',
        'we'       => 'وي (WE)',
        'other'    => 'أخرى',
    ];

    public const FUEL_PROVIDERS = [
        'total' => 'توتال إنرجيز (Total)',
        'other' => 'أخرى',
    ];

    public const MODES = [
        'company'        => 'تتحملها الشركة بالكامل (لا يُخصم)',
        'full'           => 'يتحملها الموظف بالكامل',
        'excess'         => 'الشركة حد ثابت والباقي على الموظف',
        'fixed_employee' => 'الموظف مبلغ ثابت والباقي على الشركة',
        'percentage'     => 'تقسيم بنسبة مئوية % (موظف / شركة)',
    ];

    protected $fillable = [
        'employee_id', 'category', 'mobile_number', 'carrier',
        'deduction_mode', 'plan_limit', 'is_active',
        'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'plan_limit' => 'decimal:2',
            'is_active'  => 'boolean',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(HrEmployee::class, 'employee_id');
    }

    public function bills(): HasMany
    {
        return $this->hasMany(HrTelecomBill::class, 'mobile_line_id');
    }

    public function computeDeductions(float $billAmount): array
    {
        return static::computeSplit((string) $this->deduction_mode, (float) $this->plan_limit, $billAmount);
    }

    public static function computeSplit(string $mode, float $limitOrPct, float $totalAmount): array
    {
        $bill = max(0, round($totalAmount, 2));
        $limit = max(0, $limitOrPct);

        if ($mode === 'company') {
            return [
                'company_share'      => $bill,
                'employee_deduction' => 0.0,
            ];
        }

        if ($mode === 'percentage') {
            $empPct = min(100.0, max(0.0, $limit));
            $employeeDeduction = round($bill * ($empPct / 100.0), 2);
            $companyShare = round(max(0, $bill - $employeeDeduction), 2);
            return [
                'company_share'      => $companyShare,
                'employee_deduction' => $employeeDeduction,
            ];
        }

        if ($mode === 'fixed_employee') {
            $employeeDeduction = min($bill, round($limit, 2));
            $companyShare = round(max(0, $bill - $employeeDeduction), 2);
            return [
                'company_share'      => $companyShare,
                'employee_deduction' => round($employeeDeduction, 2),
            ];
        }

        if ($mode === 'excess' && $limit > 0) {
            $companyShare = min($bill, round($limit, 2));
            $employeeDeduction = round(max(0, $bill - $companyShare), 2);
            return [
                'company_share'      => round($companyShare, 2),
                'employee_deduction' => $employeeDeduction,
            ];
        }

        return [
            'company_share'      => 0.0,
            'employee_deduction' => $bill,
        ];
    }
}
