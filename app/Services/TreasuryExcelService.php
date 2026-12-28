<?php

namespace App\Services;

use App\Models\TreasuryCustody;
use App\Models\TreasuryLine;
use App\Models\TreasuryOption;
use Illuminate\Support\Collection;
use ZipArchive;

/**
 * Pure-PHP OOXML (.xlsx) and CSV importer/exporter for treasury daily ledger rows.
 */
class TreasuryExcelService
{
    public const COLUMN_KEYS = [
        'entry_date',
        'sector',
        'management',
        'department',
        'responsible_name',
        'executor_name',
        'receiver_name',
        'document_number',
        'invoice_status',
        'incoming_amount',
        'outgoing_amount',
        'nubar_party',
        'client_party',
        'account_name',
        'payment_method',
        'notes',
    ];

    public function headers(): array
    {
        return [
            'entry_date'       => __('التاريخ'),
            'sector'           => __('القطاع'),
            'management'       => __('الإدارة'),
            'department'       => __('القسم'),
            'responsible_name' => __('اسم المسؤول'),
            'executor_name'    => __('اسم المنفذ'),
            'receiver_name'    => __('اسم المستقبل'),
            'document_number'  => __('بيان / رقم المستند'),
            'invoice_status'   => __('نوع الفاتورة'),
            'incoming_amount'  => __('الوارد'),
            'outgoing_amount'  => __('المنصرف'),
            'nubar_party'      => __('جهة صرف/استلام نوبار'),
            'client_party'     => __('جهة صرف/استلام العميل'),
            'account_name'     => __('اسم الحساب'),
            'payment_method'   => __('طريقة الدفع'),
            'notes'            => __('ملاحظات'),
        ];
    }

    public function exportLines(Collection $lines, string $outputPath): void
    {
        $headers = array_values($this->headers());
        $rows = [$headers];

        foreach ($lines as $line) {
            /** @var TreasuryLine $line */
            $rows[] = [
                $line->entry_date?->format('Y-m-d') ?? '',
                $line->sector,
                $line->management,
                $line->department,
                $line->responsible_name,
                $line->executor_name,
                $line->receiver_name,
                $line->document_number ?? '',
                $line->invoiceStatusLabel(),
                (float) $line->incoming_amount,
                (float) $line->outgoing_amount,
                $line->nubar_party_label,
                $line->client_party_label,
                $line->account_name_label,
                $line->payment_method_label,
                $line->notes ?? '',
            ];
        }

        $this->writeXlsx($outputPath, [
            ['name' => 'Treasury Ledger', 'rows' => $rows, 'numeric_cols' => [9, 10]],
        ]);
    }

    public function exportTemplate(string $outputPath): void
    {
        $headers = array_values($this->headers());
        $options = TreasuryOption::active()->orderBy('category')->orderBy('sort_order')->get()->groupBy('category');

        $sampleNubar = $options->get('nubar_party')?->first()?->label ?? 'خزينة المقر الرئيسي';
        $sampleClient = $options->get('client_party')?->first()?->label ?? 'عميل نقدي';
        $sampleAccount = $options->get('account_name')?->first()?->label ?? 'الصندوق الرئيسي';
        $sampleMethod = $options->get('payment_method')?->first()?->label ?? 'نقدي';

        $ledgerRows = [
            $headers,
            [
                now()->format('Y-m-d'),
                'العمليات',
                'الإدارة المالية',
                'الخزينة',
                'أحمد محمد',
                'كريم علي',
                'محمود حسن',
                'DOC-1001',
                __('فاتورة معتمدة'),
                15000,
                0,
                $sampleNubar,
                $sampleClient,
                $sampleAccount,
                $sampleMethod,
                'عينة جاهزة للتعديل',
            ],
        ];

        $refRows = [[__('التصنيف'), __('القيم النشطة المتاحة')]];
        foreach (TreasuryOption::REQUIRED_LIST_CATEGORIES as $cat) {
            $catTitle = __(TreasuryOption::CATEGORIES[$cat] ?? $cat);
            $items = $options->get($cat, collect());
            if ($items->isEmpty()) {
                $refRows[] = [$catTitle, __('لا توجد قيم مضافة بعد — أضفها من إعدادات الخزنة')];
            } else {
                foreach ($items as $opt) {
                    $refRows[] = [$catTitle, $opt->label];
                }
            }
        }

        $this->writeXlsx($outputPath, [
            ['name' => 'Template', 'rows' => $ledgerRows, 'numeric_cols' => [9, 10]],
            ['name' => 'Valid Options', 'rows' => $refRows, 'numeric_cols' => []],
        ]);
    }

    /**
     * Parse an uploaded .xlsx or .csv file into normalized associative row arrays.
     */
    public function parseUploadedFile(string $path, string $extension): array
    {
        $rawRows = strtolower($extension) === 'csv'
            ? $this->readCsv($path)
            : $this->readXlsx($path);

        if (count($rawRows) < 2) {
            return [];
        }

        $headerRow = array_map(fn ($h) => $this->mapHeader((string) $h), $rawRows[0]);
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
                $c->issued_date?->format('Y-m-d') ?? '',
                $c->due_date?->format('Y-m-d') ?? '',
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
            ['name' => 'Custodies', 'rows' => $rows, 'numeric_cols' => [8, 9, 10, 11]],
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
                now()->format('Y-m-d'),
                now()->addDays(7)->format('Y-m-d'),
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
                now()->format('Y-m-d'),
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
            ['name' => 'Custodies Template', 'rows' => $rows, 'numeric_cols' => [7, 8, 9]],
            ['name' => 'Instructions', 'rows' => $notesRows, 'numeric_cols' => []],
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

    private function mapCustodyHeader(string $header): ?string
    {
        $h = mb_strtolower(trim($header), 'UTF-8');
        $h = preg_replace('/[*:\(\)\[\]\x{0640}]+/u', ' ', $h) ?? $h;
        $h = trim(preg_replace('/\s+/u', ' ', $h) ?? $h);
        $h = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $h);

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
        $h = mb_strtolower(trim($header), 'UTF-8');
        $h = preg_replace('/[*:\(\)\[\]\x{0640}]+/u', ' ', $h) ?? $h;
        $h = trim(preg_replace('/\s+/u', ' ', $h) ?? $h);
        $h = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $h);

        $aliases = [
            'entry_date'       => ['entry_date', 'date', 'التاريخ', 'تاريخ', 'تاريخ القيد', 'تاريخ العمليه'],
            'sector'           => ['sector', 'القطاع', 'قطاع'],
            'management'       => ['management', 'الاداره', 'اداره'],
            'department'       => ['department', 'القسم', 'قسم'],
            'responsible_name' => ['responsible_name', 'responsible', 'اسم المسئول', 'اسم المسؤول', 'المسؤول', 'المسئول'],
            'executor_name'    => ['executor_name', 'executor', 'اسم المنفذ', 'المنفذ'],
            'receiver_name'    => ['receiver_name', 'receiver', 'اسم المستقبل', 'المستقبل', 'المستلم'],
            'document_number'  => ['document_number', 'document', 'بيان / رقم المستند', 'رقم المستند', 'المستند', 'البيان', 'بيان', 'رقم الفاتوره'],
            'invoice_status'   => ['invoice_status', 'نوع الفاتوره', 'حاله الفاتوره', 'الفاتوره'],
            'incoming_amount'  => ['incoming_amount', 'incoming', 'الوارد', 'وارد', 'المبلغ الوارد'],
            'outgoing_amount'  => ['outgoing_amount', 'outgoing', 'المنصرف', 'منصرف', 'المبلغ المنصرف'],
            'nubar_party'      => ['nubar_party', 'جهه صرف/استلام نوبار', 'جهه نوبار', 'جهه صرف نوبار', 'جهه استلام نوبار'],
            'client_party'     => ['client_party', 'جهه صرف/استلام العميل', 'جهه العميل', 'العميل', 'اسم العميل', 'جهه الصرف', 'جهه الاستلام'],
            'account_name'     => ['account_name', 'account', 'اسم الحساب', 'الحساب'],
            'payment_method'   => ['payment_method', 'طريقه الدفع', 'طريقه السداد', 'الدفع'],
            'notes'            => ['notes', 'ملاحظات', 'ملاحظه'],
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
                $val = '';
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
                $this->worksheetXml($sheet['rows'], $sheet['numeric_cols'] ?? [])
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
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00"/></numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1E293B"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border><left style="thin"><color rgb="FFCBD5E1"/></left><right style="thin"><color rgb="FFCBD5E1"/></right><top style="thin"><color rgb="FFCBD5E1"/></top><bottom style="thin"><color rgb="FFCBD5E1"/></bottom></border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function worksheetXml(array $rows, array $numericCols): string
    {
        $colCount = $rows ? count($rows[0]) : 1;
        $colsXml = '<cols>';
        for ($c = 1; $c <= $colCount; $c++) {
            $colsXml .= "<col min=\"{$c}\" max=\"{$c}\" width=\"20\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $rtl = app()->getLocale() === 'ar' ? '1' : '0';
        $sheetData = '<sheetData>';

        foreach ($rows as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $sheetData .= "<row r=\"{$rowNum}\">";
            foreach ($row as $cIdx => $val) {
                $ref = $this->colIndexToLetter($cIdx) . $rowNum;
                if ($rIdx === 0) {
                    $sheetData .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"1\"><is><t>" . $this->xmlEscape((string) $val) . "</t></is></c>";
                } elseif (in_array($cIdx, $numericCols, true) && is_numeric($val)) {
                    $sheetData .= "<c r=\"{$ref}\" s=\"2\"><v>" . ((float) $val) . "</v></c>";
                } else {
                    $sheetData .= "<c r=\"{$ref}\" t=\"inlineStr\" s=\"0\"><is><t>" . $this->xmlEscape((string) $val) . "</t></is></c>";
                }
            }
            $sheetData .= '</row>';
        }
        $sheetData .= '</sheetData>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . "<sheetViews><sheetView rightToLeft=\"{$rtl}\" workbookViewId=\"0\"/></sheetViews>"
            . $colsXml
            . $sheetData
            . '</worksheet>';
    }
}
