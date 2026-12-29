<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\TreasuryCustody;
use App\Models\TreasuryLine;
use App\Models\TreasuryOption;
use App\Models\TreasurySheet;
use Illuminate\Support\Collection;
use ZipArchive;

/**
 * Pure-PHP OOXML (.xlsx) and CSV importer/exporter for treasury daily ledger rows.
 * Export and Import share the exact same unified 19-column RTL sheet layout.
 */
class TreasuryExcelService
{
    public const COLUMN_KEYS = [
        'entry_date',
        'incoming_amount',
        'outgoing_amount',
        'running_balance',
        'routing',
        'payment_method',
        'statement',
        'account_name',
        'notes',
        'sector',
        'management',
        'department',
        'expense_item',
        'responsible_name',
        'executor_name',
        'extra_details',
        'document_number',
        'approved_amount',
        'unapproved_amount',
    ];

    public function headers(): array
    {
        return [
            'entry_date'        => __('تاريخ'),
            'incoming_amount'   => __('وارد'),
            'outgoing_amount'   => __('منصرف'),
            'running_balance'   => __('الرصيد'),
            'routing'           => __('التوجيه'),
            'payment_method'    => __('طريقة الدفع'),
            'statement'         => __('بيان العملية'),
            'account_name'      => __('اسم الحساب'),
            'notes'             => __('ملاحظات'),
            'sector'            => __('القطاع'),
            'management'        => __('الإدارة'),
            'department'        => __('القسم'),
            'expense_item'      => __('البند'),
            'responsible_name'  => __('اسم المسؤول'),
            'executor_name'     => __('اسم المنفذ'),
            'extra_details'     => __('بيانات أخرى'),
            'document_number'   => __('مستندات الخزنة'),
            'approved_amount'   => __('المبلغ المعتمد'),
            'unapproved_amount' => __('المبلغ الغير معتمد'),
        ];
    }

    private function bannerRow(?TreasurySheet $sheet = null): array
    {
        $title = $sheet ? ('يومية ' . $sheet->display_title) : __('يومية الخزنة');
        $company = Setting::appName() ?: 'ELNUBAR TRADING COMPANY';
        $owner = $sheet?->sector_head_name ?: (auth()->user()?->name ?? '');
        $row = array_fill(0, count(self::COLUMN_KEYS), '');
        $row[0] = now()->format('Y/m/d');
        $row[1] = $title;
        $row[4] = $owner;
        $row[5] = 'T';
        $row[7] = 'Treasury ' . now()->year;
        $row[8] = $company;
        return $row;
    }

    public function exportLines(Collection $lines, string $outputPath, ?TreasurySheet $sheet = null): void
    {
        $headers = array_values($this->headers());
        $opening = $sheet ? (float) $sheet->opening_balance : 0.0;
        $rows = [
            $this->bannerRow($sheet),
            $headers,
        ];

        $running = $opening;
        $openingRow = array_fill(0, count(self::COLUMN_KEYS), '');
        $openingRow[0] = ($lines->first()?->entry_date ?? now())->format('Y/m/d');
        $openingRow[1] = $opening > 0 ? $opening : '';
        $openingRow[2] = $opening < 0 ? abs($opening) : '';
        $openingRow[3] = $running;
        $openingRow[6] = __('رصيد افتتاحي');
        $rows[] = $openingRow;

        $redCols = [1, 3, 9, 17];
        $redRows = [2]; // opening balance row styled in red

        foreach ($lines as $idx => $line) {
            /** @var TreasuryLine $line */
            $in = (float) $line->incoming_amount;
            $out = (float) $line->outgoing_amount;
            $running += $in - $out;
            $app = (float) ($line->approved_amount ?? 0);
            $unapp = (float) ($line->unapproved_amount ?? 0);

            if ($in > 0 && $out <= 0) {
                $redRows[] = $idx + 3;
            }

            $rows[] = [
                $line->entry_date?->format('Y/m/d') ?? '',
                $in > 0 ? $in : '',
                $out > 0 ? $out : '',
                $running,
                $line->routing ?? '',
                $line->payment_method_label ?? '',
                $line->statement ?? '',
                $line->account_name_label ?? '',
                $line->notes ?? '',
                $line->sector ?? '',
                $line->management ?? '',
                $line->department ?? '',
                $line->expense_item ?? '',
                $line->responsible_name ?? '',
                $line->executor_name ?? '',
                $line->extra_details ?? '',
                $line->document_number ?? '',
                $app > 0 ? $app : '',
                $unapp > 0 ? $unapp : '',
            ];
        }

        $sheetName = $sheet ? mb_substr('يومية ' . $sheet->display_title, 0, 31) : 'Treasury Ledger';
        $this->writeXlsx($outputPath, [
            [
                'name'                => $sheetName,
                'rows'                => $rows,
                'numeric_cols'        => [1, 2, 3, 17, 18],
                'header_row'          => 1,
                'banner_row'          => 0,
                'red_cols'            => $redCols,
                'red_rows'            => $redRows,
                'blue_header_cols'    => [17, 18],
                'merges'              => ['B1:D1', 'I1:K1'],
                'col_widths'          => [14, 14, 14, 14, 13, 13, 30, 17, 20, 15, 16, 17, 15, 16, 16, 16, 16, 15, 16],
                'freeze_rows'         => 2,
                'force_rtl'           => true,
            ],
        ]);
    }

    public function exportTemplate(string $outputPath, ?TreasurySheet $sheet = null): void
    {
        $headers = array_values($this->headers());
        $options = TreasuryOption::active()->orderBy('category')->orderBy('sort_order')->get()->groupBy('category');
        $today = now()->format('Y/m/d');
        $sectorSample = $sheet?->sector ?: ($options->get('sector')?->first()?->label ?? 'المقاولات');
        $methodCash = $options->get('payment_method')?->first()?->label ?? 'نقدا';

        $opening = $sheet ? (float) $sheet->opening_balance : 0.0;
        $r1 = $opening;
        $r2 = $r1 + 50000;
        $r3 = $r2 - 50000;
        $r4 = $r3 + 114220;
        $r5 = $r4 - 114220;

        $ledgerRows = [
            $this->bannerRow($sheet),
            $headers,
            // Opening balance row
            [
                $today, $opening > 0 ? $opening : '', '', $r1, '', '', __('رصيد افتتاحي'), '', '', '', '', '', '', '', '', '', '', '', '',
            ],
            // Incoming funding row
            [
                $today, 50000, '', $r2, '', '', 'وارد خزينة 1', '', '', $sectorSample, '', '', '', '', '', '', '', '', '',
            ],
            // Unapproved expense sample
            [
                $today, '', 50000, $r3, 'دفعات', $methodCash, 'دفعة مورد / مقاول', 'اسم الحساب', 'ملاحظة', $sectorSample, 'دفعات', 'اسم المشروع', 'الومنيوم', 'اسم المسؤول', 'اسم المنفذ', '', 'ايصال صرف', '', 50000,
            ],
            // Incoming funding row 2
            [
                $today, 114220, '', $r4, '', '', 'وارد خزينة 1', '', '', $sectorSample, '', '', '', '', '', '', '', '', '',
            ],
            // Approved expense sample
            [
                $today, '', 114220, $r5, 'مصروفات', $methodCash, 'مرتبات موظفين', 'مرتبات', 'مرتبات', $sectorSample, 'الموارد البشرية', 'مرتبات', 'مرتبات', 'اسم المسؤول', 'اسم المنفذ', '', 'كشف مرتبات', 114220, '',
            ],
        ];

        $refRows = [[__('التصنيف'), __('القيم النشطة المتاحة')]];
        foreach (TreasuryOption::CATEGORIES as $cat => $catLabel) {
            $catTitle = __($catLabel);
            $items = $options->get($cat, collect());
            if ($items->isEmpty()) {
                $refRows[] = [$catTitle, __('تُضاف تلقائياً عند الاستيراد أو من إعدادات الخزنة')];
            } else {
                foreach ($items as $opt) {
                    $refRows[] = [$catTitle, $opt->label];
                }
            }
        }

        $notesRows = [
            [__('الملاحظة'), __('الشرح')],
            [__('نفس الشيت'), __('هذا النموذج مطابق تماماً لشيت يومية الخزنة (19 عمود من اليمين لليسار) ويمكنك رفع شيت المقاولات أو أي خزنة مباشرةً بنفس الشكل.')],
            [__('الصف 2'), __('صف العناوين — لا تقم بحذفه (ويمكن للنظام التعرف عليه سواء في الصف 1 أو الصف 2).')],
            [__('رصيد افتتاحي'), __('إذا احتوى عمود بيان العملية على «رصيد افتتاحي» يُحدّث به الرصيد الافتتاحي للدفتر تلقائياً ولا يُضاف كحركة مكررة.')],
            [__('المبلغ المعتمد / الغير معتمد'), __('يمكنك تركهما فارغين في سطور الوارد/العُهد، أو تعبئة أحدهما، أو تقسيم السطر بينهما.')],
        ];

        $sheetName = $sheet ? mb_substr('يومية ' . $sheet->display_title, 0, 31) : 'يومية الخزنة';
        $this->writeXlsx($outputPath, [
            [
                'name'                => $sheetName,
                'rows'                => $ledgerRows,
                'numeric_cols'        => [1, 2, 3, 17, 18],
                'header_row'          => 1,
                'banner_row'          => 0,
                'red_cols'            => [1, 3, 9, 17],
                'red_rows'            => [2, 3, 5],
                'blue_header_cols'    => [17, 18],
                'merges'              => ['B1:D1', 'I1:K1'],
                'col_widths'          => [14, 14, 14, 14, 13, 13, 30, 17, 20, 15, 16, 17, 15, 16, 16, 16, 16, 15, 16],
                'freeze_rows'         => 2,
                'force_rtl'           => true,
            ],
            ['name' => 'Valid Options', 'rows' => $refRows, 'numeric_cols' => [], 'header_row' => 0],
            ['name' => 'Instructions', 'rows' => $notesRows, 'numeric_cols' => [], 'header_row' => 0],
        ]);
    }

    /**
     * Parse an uploaded .xlsx or .csv file into normalized associative row arrays.
     * Auto-detects header row within the first 10 rows so sheets with a title banner (Row 2 headers) work directly.
     */
    public function parseUploadedFile(string $path, string $extension, ?array &$presentColumns = null): array
    {
        $rawRows = strtolower($extension) === 'csv'
            ? $this->readCsv($path)
            : $this->readXlsx($path);

        if (count($rawRows) < 2) {
            return [];
        }

        // Auto-detect header row (row with highest number of recognized column aliases)
        $bestIdx = 0;
        $bestScore = 0;
        $bestMapped = [];
        $scanLimit = min(10, count($rawRows));

        for ($r = 0; $r < $scanLimit; $r++) {
            $mapped = array_map(fn ($h) => $this->mapHeader((string) $h), $rawRows[$r]);
            $score = count(array_filter($mapped, fn ($k) => $k !== null));
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIdx = $r;
                $bestMapped = $mapped;
            }
        }

        if ($bestScore < 3) {
            return [];
        }

        $presentColumns = array_values(array_unique(array_filter($bestMapped, fn ($k) => $k !== null)));
        $parsed = [];

        foreach (array_slice($rawRows, $bestIdx + 1) as $idx => $row) {
            $assoc = [];
            $hasAnyValue = false;
            foreach ($bestMapped as $colIdx => $key) {
                if ($key === null) {
                    continue;
                }
                $val = trim((string) ($row[$colIdx] ?? ''));
                if ($val !== '') {
                    $hasAnyValue = true;
                }
                // Keep first non-empty value when duplicate alias exists
                if (!isset($assoc[$key]) || $assoc[$key] === '') {
                    $assoc[$key] = $val;
                }
            }
            if ($hasAnyValue) {
                $parsed[] = ['row_number' => $bestIdx + $idx + 2, 'data' => $assoc];
            }
        }

        return $parsed;
    }

    public function exportCustodies(Collection $custodies, string $outputPath): void
    {
        $headers = [
            __('كود العهدة'),
            __('النوع'),
            __('المستلم / الموظف'),
            __('الخزنة المصروف منها'),
            __('القطاع'),
            __('المسؤول'),
            __('تاريخ الصرف'),
            __('موعد التسوية المتوقع'),
            __('مبلغ العهدة'),
            __('المسوّى بمصروفات'),
            __('المردود نقداً'),
            __('المتبقي'),
            __('الحالة'),
            __('رقم المستند'),
            __('الغرض / البيان'),
            __('ملاحظات'),
        ];

        $rows = [$headers];
        foreach ($custodies as $c) {
            /** @var TreasuryCustody $c */
            $rows[] = [
                $c->custody_code,
                __(TreasuryCustody::HOLDER_TYPES[$c->holder_type] ?? $c->holder_type),
                $c->display_holder_name,
                $c->sourceSheet?->display_title ?? '',
                $c->sector ?? '',
                $c->display_sector_head_name,
                $c->issued_date?->format('Y/m/d') ?? '',
                $c->due_date?->format('Y/m/d') ?? '',
                (float) $c->issued_amount,
                (float) $c->settled_expenses_amount,
                (float) $c->returned_cash_amount,
                (float) $c->remaining_amount,
                __(TreasuryCustody::STATUSES[$c->status] ?? $c->status),
                $c->document_number ?? '',
                $c->purpose ?? '',
                $c->notes ?? '',
            ];
        }

        $this->writeXlsx($outputPath, [
            ['name' => 'Custodies', 'rows' => $rows, 'numeric_cols' => [8, 9, 10, 11], 'header_row' => 0],
        ]);
    }

    public function exportCustodyTemplate(string $outputPath, ?string $defaultSheetTitle = null): void
    {
        $sheetLabel = $defaultSheetTitle ?: __('الخزينة الرئيسية');
        $headers = [
            __('المستلم / الموظف'),
            __('النوع'),
            __('الخزنة المصروف منها'),
            __('القطاع'),
            __('المسؤول'),
            __('تاريخ الصرف'),
            __('موعد التسوية المتوقع'),
            __('مبلغ العهدة'),
            __('المسوّى بمصروفات'),
            __('المردود نقداً'),
            __('رقم المستند'),
            __('الغرض / البيان'),
            __('ملاحظات'),
        ];

        $rows = [
            $headers,
            [
                'أحمد محمد',
                __('موظف'),
                $sheetLabel,
                '',
                '',
                now()->format('Y/m/d'),
                now()->addDays(7)->format('Y/m/d'),
                5000,
                0,
                0,
                'DOC-101',
                __('مشتريات وتشغيل'),
                __('عهدة مفتوحة جديدة'),
            ],
            [
                __('خزنة الصيانة'),
                __('خزنة فرعية'),
                $sheetLabel,
                __('الصيانة'),
                __('مدير الصيانة'),
                now()->format('Y/m/d'),
                '',
                25000,
                0,
                0,
                'DOC-102',
                __('تمويل خزنة فرعية عن طريق المسؤول'),
                '',
            ],
        ];

        $notesRows = [
            [__('العمود'), __('الشرح')],
            [__('المستلم / الموظف'), __('مطلوب: اسم الموظف أو اسم الخزنة الفرعية (أي اسم جديد يتسجل تلقائياً في الموظفين والمستخدمين)')],
            [__('النوع'), __('اختياري: موظف (افتراضي) أو خزنة فرعية')],
            [__('الخزنة المصروف منها'), __('اختياري: لو تُركت فارغة يتم الصرف من الخزنة المختارة في نافذة الاستيراد')],
            [__('القطاع'), __('اختياري لعُهد الخزن الفرعية: يُملأ تلقائياً من إعدادات الخزنة إن لم يُكتب')],
            [__('المسؤول'), __('اختياري: اسم أو منصب المسؤول الوحيد عن العهدة (مثلاً: مدير الصيانة)')],
            [__('تاريخ الصرف'), __('اختياري: صيغة YYYY-MM-DD (ولو فارغ يسجل بتاريخ اليوم)')],
            [__('مبلغ العهدة'), __('مطلوب: رقم أكبر من صفر')],
            [__('المسوّى بمصروفات'), __('اختياري: لو تم تسوية جزء أو كل العهدة بالفعل قبل الاستيراد')],
            [__('المردود نقداً'), __('اختياري: المبلغ النقدي المرتجع للخزنة إن وجد')],
        ];

        $this->writeXlsx($outputPath, [
            ['name' => 'Custodies Template', 'rows' => $rows, 'numeric_cols' => [7, 8, 9], 'header_row' => 0],
            ['name' => 'Instructions', 'rows' => $notesRows, 'numeric_cols' => [], 'header_row' => 0],
        ]);
    }

    public function parseCustodyFile(string $path, string $extension): array
    {
        $rawRows = strtolower($extension) === 'csv'
            ? $this->readCsv($path)
            : $this->readXlsx($path);

        if (count($rawRows) < 2) {
            return [];
        }

        $headerRow = array_map(fn ($h) => $this->mapCustodyHeader((string) $h), $rawRows[0]);
        $parsed = [];

        foreach (array_slice($rawRows, 1) as $idx => $row) {
            $assoc = [];
            $hasAnyValue = false;
            foreach ($headerRow as $colIdx => $key) {
                if ($key === null) {
                    continue;
                }
                $val = trim((string) ($row[$colIdx] ?? ''));
                if ($val !== '') {
                    $hasAnyValue = true;
                }
                $assoc[$key] = $val;
            }
            if ($hasAnyValue) {
                $parsed[] = ['row_number' => $idx + 2, 'data' => $assoc];
            }
        }

        return $parsed;
    }

    private function normalizeHeader(string $header): string
    {
        $h = mb_strtolower(trim($header), 'UTF-8');
        $h = preg_replace('/[*:\(\)\[\]\x{0640}]+/u', ' ', $h) ?? $h;
        $h = trim(preg_replace('/\s+/u', ' ', $h) ?? $h);
        return str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $h);
    }

    private function mapCustodyHeader(string $header): ?string
    {
        $h = $this->normalizeHeader($header);

        $aliases = [
            'holder_name'     => ['holder_name', 'employee', 'employee_name', 'name', 'المستلم / الموظف', 'المستلم', 'اسم الموظف', 'الموظف', 'الشخص / الجهه', 'الشخص', 'الجهه', 'الاسم', 'مستلم العهده', 'صاحب العهده'],
            'holder_type'     => ['holder_type', 'type', 'النوع', 'نوع العهده', 'نوع المستلم'],
            'source_sheet'    => ['source_sheet', 'sheet', 'الخزنه المصروف منها', 'من خزنه', 'من خزنه / البيان', 'الخزنه', 'الدفتر'],
            'sector'          => ['sector', 'القطاع', 'قطاع'],
            'sector_head'     => ['sector_head', 'responsible', 'المسؤول', 'المسئول', 'المسؤول عن العهده', 'المسئول عن العهده', 'رئيس القطاع', 'رئيس قطاع'],
            'sector_managers' => ['sector_managers', 'مديرو القطاع', 'مديرين القطاع', 'مدير القطاع', 'المديرين', 'المديرون'],
            'issued_date'     => ['issued_date', 'date', 'تاريخ الصرف', 'التاريخ', 'تاريخ'],
            'due_date'        => ['due_date', 'موعد التسويه المتوقع', 'موعد التسويه', 'تاريخ التسويه', 'تاريخ الاستحقاق'],
            'issued_amount'   => ['issued_amount', 'amount', 'مبلغ العهده', 'المبلغ', 'قيمه العهده', 'القيمه', 'المنصرف'],
            'settled_amount'  => ['settled_amount', 'settled', 'المسوي بمصروفات', 'المسوى بمصروفات', 'المسوي', 'المسوى', 'المبلغ المسوي', 'التسويه', 'المصروفات المسواه'],
            'returned_amount' => ['returned_amount', 'returned', 'المردود نقدا', 'رد نقدي', 'مرتجع نقدي', 'المرتجع'],
            'document_number' => ['document_number', 'doc', 'document', 'رقم المستند', 'رقم السند', 'المستند'],
            'purpose'         => ['purpose', 'الغرض / البيان', 'الغرض', 'البيان', 'التفاصيل'],
            'notes'           => ['notes', 'ملاحظات', 'ملاحظه'],
        ];

        foreach ($aliases as $key => $list) {
            if (in_array($h, $list, true)) {
                return $key;
            }
        }

        return null;
    }

    private function mapHeader(string $header): ?string
    {
        $h = $this->normalizeHeader($header);
        if ($h === '') {
            return null;
        }

        $aliases = [
            'entry_date'        => ['entry_date', 'date', 'التاريخ', 'تاريخ', 'تاريخ القيد', 'تاريخ العمليه'],
            'incoming_amount'   => ['incoming_amount', 'incoming', 'الوارد', 'وارد', 'المبلغ الوارد'],
            'outgoing_amount'   => ['outgoing_amount', 'outgoing', 'المنصرف', 'منصرف', 'المبلغ المنصرف'],
            'running_balance'   => ['running_balance', 'balance', 'الرصيد', 'رصيد'],
            'routing'           => ['routing', 'direction', 'التوجيه', 'توجيه'],
            'payment_method'    => ['payment_method', 'طريقه الدفع', 'طريقه السداد', 'الدفع'],
            'statement'         => ['statement', 'description', 'بيان العمليه', 'البيان', 'بيان', 'وصف العمليه', 'التفاصيل'],
            'account_name'      => ['account_name', 'account', 'اسم الحساب', 'الحساب'],
            'notes'             => ['notes', 'ملاحظات', 'ملاحظه'],
            'sector'            => ['sector', 'القطاع', 'قطاع'],
            'management'        => ['management', 'الاداره', 'اداره'],
            'department'        => ['department', 'القسم', 'قسم'],
            'expense_item'      => ['expense_item', 'item', 'البند', 'بند'],
            'responsible_name'  => ['responsible_name', 'responsible', 'اسم المسئول', 'اسم المسؤول', 'المسؤول', 'المسئول'],
            'executor_name'     => ['executor_name', 'executor', 'اسم المنفذ', 'المنفذ'],
            'receiver_name'     => ['receiver_name', 'receiver', 'اسم المستقبل', 'المستقبل', 'المستلم'],
            'extra_details'     => ['extra_details', 'extra', 'بيانات اخري', 'بيانات أخرى', 'معلومات اخري', 'تفاصيل اخري'],
            'document_number'   => ['document_number', 'document', 'مستندات الخزنه', 'مستندات خزنه', 'بيان / رقم المستند', 'رقم المستند', 'المستند', 'رقم الفاتوره', 'مستند'],
            'invoice_status'    => ['invoice_status', 'نوع الفاتوره', 'حاله الفاتوره', 'الفاتوره'],
            'approved_amount'   => ['approved_amount', 'المبلغ المعتمد', 'مبلغ معتمد', 'معتمد'],
            'unapproved_amount' => ['unapproved_amount', 'المبلغ الغير معتمد', 'المبلغ غير معتمد', 'مبلغ غير معتمد', 'الغير معتمد', 'غير معتمد'],
            'nubar_party'       => ['nubar_party', 'جهه صرف/استلام نوبار', 'جهه نوبار', 'جهه صرف نوبار', 'جهه استلام نوبار'],
            'client_party'      => ['client_party', 'جهه صرف/استلام العميل', 'جهه العميل', 'العميل', 'اسم العميل', 'جهه الصرف', 'جهه الاستلام'],
        ];

        foreach ($aliases as $key => $list) {
            if (in_array($h, $list, true)) {
                return $key;
            }
        }

        return null;
    }

    private function readCsv(string $path): array
    {
        $content = @file_get_contents($path);
        if ($content === false) {
            return [];
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1256, ISO-8859-1');
        }

        $lines = preg_split('/\R/u', $content) ?: [];
        $rows = [];
        $first = $lines[0] ?? '';
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $rows[] = str_getcsv($line, $delim);
        }

        return $rows;
    }

    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException(__('تعذر فتح ملف الإكسيل.'));
        }

        $shared = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $shared[] = (string) $si->t;
                    } else {
                        $buf = '';
                        foreach ($si->r as $r) {
                            $buf .= (string) ($r->t ?? '');
                        }
                        $shared[] = $buf;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        if ($sheetXml === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $name = (string) $zip->getNameIndex($i);
                if (str_starts_with($name, 'xl/worksheets/sheet') && str_ends_with($name, '.xml')) {
                    $sheetXml = $zip->getFromIndex($i);
                    break;
                }
            }
        }
        $zip->close();

        if ($sheetXml === false) {
            return [];
        }

        $xml = @simplexml_load_string($sheetXml);
        if (!$xml || !isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowData = [];
            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $colIdx = $this->colRefToIndex($ref);
                $type = (string) $cell['t'];
                if ($type === 's') {
                    $idx = (int) $cell->v;
                    $val = $shared[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowData[$colIdx] = $val;
            }
            if ($rowData) {
                $maxCol = max(array_keys($rowData));
                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[] = $rowData[$i] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    private function colRefToIndex(string $ref): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($ref));
        $idx = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - 64);
        }
        return max(0, $idx - 1);
    }

    private function colIndexToLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letter = chr(65 + $rem) . $letter;
            $n = intdiv($n - 1, 26);
        }
        return $letter;
    }

    private function writeXlsx(string $outputPath, array $sheets): void
    {
        $zip = new ZipArchive();
        if ($zip->open($outputPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Failed to create XLSX file.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($sheets)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml($sheets));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($sheets)));
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        foreach ($sheets as $idx => $sheet) {
            $sheetNum = $idx + 1;
            $zip->addFromString(
                "xl/worksheets/sheet{$sheetNum}.xml",
                $this->worksheetXml($sheet)
            );
        }

        $zip->close();
    }

    private function xmlEscape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbookXml(array $sheets): string
    {
        $nodes = '';
        foreach ($sheets as $idx => $sheet) {
            $id = $idx + 1;
            $name = $this->xmlEscape(mb_substr($sheet['name'], 0, 31));
            $nodes .= "<sheet name=\"{$name}\" sheetId=\"{$id}\" r:id=\"rId{$id}\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $nodes . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId' . $styleId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        // Styles:
        // 0 = default bold-clean text (black thin border)
        // 1 = dark navy header #002060 (white bold)
        // 2 = numeric 0.00 (black bold)
        // 3 = green banner #92D050 (black bold 11pt)
        // 4 = red bold text #FF0000
        // 5 = red bold numeric 0.00 #FF0000
        // 6 = bright royal blue header #0070C0 (white bold) for approved/unapproved cols
        // 7 = green banner #92D050 title (black bold 12pt)
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.00"/></numFmts>'
            . '<fonts count="5">'
            . '<font><b/><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFF0000"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '<font><sz val="11"/><color rgb="FF000000"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF002060"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF92D050"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0070C0"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FF000000"/></left><right style="thin"><color rgb="FF000000"/></right><top style="thin"><color rgb="FF000000"/></top><bottom style="thin"><color rgb="FF000000"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="4" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="8">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="2" fillId="0" borderId="1" xfId="0" applyFont="1" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="4" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function worksheetXml(array $sheet): string
    {
        $rows = $sheet['rows'];
        $numericCols = $sheet['numeric_cols'] ?? [];
        $headerRow = $sheet['header_row'] ?? 0;
        $bannerRow = $sheet['banner_row'] ?? null;
        $redCols = $sheet['red_cols'] ?? [];
        $redRows = $sheet['red_rows'] ?? [];
        $blueHeaderCols = $sheet['blue_header_cols'] ?? [];
        $merges = $sheet['merges'] ?? [];
        $colWidths = $sheet['col_widths'] ?? [];
        $freezeRows = (int) ($sheet['freeze_rows'] ?? 0);
        $rtl = !empty($sheet['force_rtl']) || app()->getLocale() === 'ar' ? '1' : '0';

        $colCount = $rows ? count($rows[$headerRow] ?? $rows[0]) : 1;
        $colsXml = '<cols>';
        for ($c = 1; $c <= $colCount; $c++) {
            $w = $colWidths[$c - 1] ?? 18;
            $colsXml .= "<col min=\"{$c}\" max=\"{$c}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $isRedRow = in_array($rIdx, $redRows, true);
            $ht = ($bannerRow !== null && $rIdx === $bannerRow) ? '24' : ($rIdx === $headerRow ? '24' : '19');
            $sheetData .= "<row r=\"{$rowNum}\" ht=\"{$ht}\" customHeight=\"1\">";
            foreach ($row as $cIdx => $val) {
                $ref = $this->colIndexToLetter($cIdx) . $rowNum;
                if ($bannerRow !== null && $rIdx === $bannerRow) {
                    $bStyle = in_array($cIdx, [1, 8], true) ? '7' : '3';
                    $sheetData .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$bStyle}\"><is><t>" . $this->xmlEscape((string) $val) . "</t></is></c>";
                } elseif ($rIdx === $headerRow) {
                    $hStyle = in_array($cIdx, $blueHeaderCols, true) ? '6' : '1';
                    $sheetData .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$hStyle}\"><is><t>" . $this->xmlEscape((string) $val) . "</t></is></c>";
                } elseif (in_array($cIdx, $numericCols, true) && $val !== '' && is_numeric($val)) {
                    $style = ($isRedRow || in_array($cIdx, $redCols, true)) ? '5' : '2';
                    $sheetData .= "<c r=\"{$ref}\" s=\"{$style}\"><v>" . ((float) $val) . "</v></c>";
                } else {
                    $style = ($isRedRow || in_array($cIdx, $redCols, true)) ? '4' : '0';
                    $sheetData .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"{$style}\"><is><t>" . $this->xmlEscape((string) $val) . "</t></is></c>";
                }
            }
            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        $mergeXml = '';
        if ($merges) {
            $mergeXml = '<mergeCells count="' . count($merges) . '">';
            foreach ($merges as $m) {
                $mergeXml .= "<mergeCell ref=\"{$m}\"/>";
            }
            $mergeXml .= '</mergeCells>';
        }

        $autoFilter = '';
        if ($colCount > 1 && $rows) {
            $lastCol = $this->colIndexToLetter($colCount - 1);
            $hNum = $headerRow + 1;
            $lastRow = count($rows);
            $autoFilter = "<autoFilter ref=\"A{$hNum}:{$lastCol}{$lastRow}\"/>";
        }

        $paneXml = '';
        if ($freezeRows > 0) {
            $topLeft = 'A' . ($freezeRows + 1);
            $paneXml = "<pane ySplit=\"{$freezeRows}\" topLeftCell=\"{$topLeft}\" activePane=\"bottomLeft\" state=\"frozen\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . "<sheetViews><sheetView rightToLeft=\"{$rtl}\" workbookViewId=\"0\">{$paneXml}</sheetView></sheetViews>"
            . $colsXml
            . $sheetData
            . $autoFilter
            . $mergeXml
            . '</worksheet>';
    }
}
