<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryOption;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Centralized schema, validation, and option resolution for treasury ledger lines and attachments.
 */
class TreasuryFieldValidator
{
    public function activeOptionsByCategory(): array
    {
        $all = TreasuryOption::active()
            ->orderBy('sort_order')
            ->orderBy('label')
            ->get()
            ->groupBy('category');

        $out = [];
        foreach (array_keys(TreasuryOption::CATEGORIES) as $cat) {
            $out[$cat] = $all->get($cat, collect());
        }

        return $out;
    }

    public function normalizeDigits(string $val): string
    {
        return strtr($val, [
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٫' => '.', '٬' => '', '،' => '',
        ]);
    }

    private function cleanNumeric(mixed $raw): string
    {
        $s = $this->normalizeDigits((string) ($raw ?? ''));
        $s = preg_replace('/[\x{00A0}\s]+/u', '', $s) ?? $s;
        $s = str_replace([',', 'EGP', 'egp', 'ج.م', 'جنيه'], '', $s);
        if ($s === '' || preg_match('/^[-–—−ـ]+$/u', $s) === 1) {
            return '0';
        }
        return $s;
    }

    /**
     * Validate a web request payload for creating or updating a treasury line.
     */
    public function validateLinePayload(array $input): array
    {
        $input['incoming_amount'] = $this->cleanNumeric($input['incoming_amount'] ?? '');
        $input['outgoing_amount'] = $this->cleanNumeric($input['outgoing_amount'] ?? '');
        $hasExplicitApproved = array_key_exists('approved_amount', $input) && trim((string) ($input['approved_amount'] ?? '')) !== '';
        $hasExplicitUnapproved = array_key_exists('unapproved_amount', $input) && trim((string) ($input['unapproved_amount'] ?? '')) !== '';
        $input['approved_amount'] = $this->cleanNumeric($input['approved_amount'] ?? '');
        $input['unapproved_amount'] = $this->cleanNumeric($input['unapproved_amount'] ?? '');

        $rules = [
            'sheet_id'             => 'nullable|exists:treasury_sheets,id',
            'entry_date'           => 'required|date',
            'routing'              => 'nullable|string|max:150',
            'statement'            => 'nullable|string|max:255',
            'sector'               => 'required|string|max:150',
            'management'           => 'required|string|max:150',
            'department'           => 'required|string|max:150',
            'expense_item'         => 'nullable|string|max:150',
            'responsible_name'     => 'nullable|string|max:150',
            'executor_name'        => 'nullable|string|max:150',
            'receiver_name'        => 'nullable|string|max:150',
            'extra_details'        => 'nullable|string|max:500',
            'document_number'      => 'nullable|string|max:150',
            'invoice_status'       => 'nullable|in:approved,unapproved',
            'incoming_amount'      => 'nullable|numeric|min:0|max:999999999999.99',
            'outgoing_amount'      => 'nullable|numeric|min:0|max:999999999999.99',
            'approved_amount'      => 'nullable|numeric|min:0|max:999999999999.99',
            'unapproved_amount'    => 'nullable|numeric|min:0|max:999999999999.99',
            'nubar_party_id'       => 'nullable|integer',
            'client_party_id'      => 'nullable|integer',
            'account_name_id'      => 'nullable|integer',
            'payment_method_id'    => 'nullable|integer',
            'nubar_party_label'    => 'nullable|string|max:150',
            'client_party_label'   => 'nullable|string|max:150',
            'account_name_label'   => 'nullable|string|max:150',
            'payment_method_label' => 'nullable|string|max:150',
            'notes'                => 'nullable|string|max:2000',
            'treasury_docs'        => 'nullable|array',
            'treasury_docs.*'      => $this->attachmentRules(),
            'received_docs'        => 'nullable|array',
            'received_docs.*'      => $this->attachmentRules(),
        ];

        $validated = Validator::make($input, $rules)->validate();

        $validated['incoming_amount'] = round((float) ($validated['incoming_amount'] ?? 0), 2);
        $validated['outgoing_amount'] = round((float) ($validated['outgoing_amount'] ?? 0), 2);
        $validated['approved_amount'] = round((float) ($validated['approved_amount'] ?? 0), 2);
        $validated['unapproved_amount'] = round((float) ($validated['unapproved_amount'] ?? 0), 2);

        if ($validated['incoming_amount'] <= 0 && $validated['outgoing_amount'] <= 0) {
            throw ValidationException::withMessages([
                'incoming_amount' => [__('يجب إدخال قيمة أكبر من صفر في خانة الوارد أو المنصرف.')],
            ]);
        }

        if ($validated['incoming_amount'] > 0 && $validated['outgoing_amount'] > 0) {
            throw ValidationException::withMessages([
                'incoming_amount' => [__('لا يمكن إدخال قيمة في الوارد والمنصرف معاً في نفس السطر — أدخل أحدهما فقط واترك الآخر صفراً.')],
            ]);
        }

        // Default text fields when omitted in unified layout
        $validated['responsible_name'] = trim((string) ($validated['responsible_name'] ?? '')) ?: __('غير محدد');
        $validated['executor_name'] = trim((string) ($validated['executor_name'] ?? '')) ?: __('غير محدد');
        $validated['receiver_name'] = trim((string) ($validated['receiver_name'] ?? '')) ?: $validated['responsible_name'];
        $validated['routing'] = trim((string) ($validated['routing'] ?? '')) ?: null;
        $validated['statement'] = trim((string) ($validated['statement'] ?? '')) ?: null;
        $validated['expense_item'] = trim((string) ($validated['expense_item'] ?? '')) ?: null;
        $validated['extra_details'] = trim((string) ($validated['extra_details'] ?? '')) ?: null;
        $validated['document_number'] = trim((string) ($validated['document_number'] ?? '')) ?: null;

        // Resolve approved / unapproved split and invoice_status
        $lineAmount = $validated['outgoing_amount'] > 0 ? $validated['outgoing_amount'] : $validated['incoming_amount'];
        $invStatus = $validated['invoice_status'] ?? 'approved';

        if ($validated['approved_amount'] > 0 || $validated['unapproved_amount'] > 0) {
            $invStatus = ($validated['unapproved_amount'] > 0 && $validated['approved_amount'] <= 0)
                ? 'unapproved'
                : 'approved';
        } elseif (!$hasExplicitApproved && !$hasExplicitUnapproved) {
            if ($invStatus === 'unapproved') {
                $validated['approved_amount'] = 0;
                $validated['unapproved_amount'] = $lineAmount;
            } else {
                $validated['approved_amount'] = $lineAmount;
                $validated['unapproved_amount'] = 0;
            }
        }
        $validated['invoice_status'] = $invStatus;

        $optionCategories = [
            'nubar_party_id'    => ['category' => 'nubar_party', 'label_col' => 'nubar_party_label', 'required' => false, 'fallback' => __('الخزنة')],
            'client_party_id'   => ['category' => 'client_party', 'label_col' => 'client_party_label', 'required' => false, 'fallback' => __('عام')],
            'account_name_id'   => ['category' => 'account_name', 'label_col' => 'account_name_label', 'required' => true, 'fallback' => __('عام')],
            'payment_method_id' => ['category' => 'payment_method', 'label_col' => 'payment_method_label', 'required' => true, 'fallback' => __('نقدي')],
        ];

        $lookup = null;
        foreach ($optionCategories as $field => $meta) {
            $opt = !empty($validated[$field])
                ? TreasuryOption::where('id', $validated[$field])->where('category', $meta['category'])->first()
                : null;

            if ($opt) {
                if (!$opt->is_active) {
                    $opt->update(['is_active' => true]);
                }
                $validated[$field] = $opt->id;
                $validated[$meta['label_col']] = $opt->label;
                continue;
            }

            $customLabel = trim((string) ($validated[$meta['label_col']] ?? ''));
            if ($customLabel === '') {
                if ($meta['required']) {
                    throw ValidationException::withMessages([
                        $field => [__('الاختيار المحدد غير متاح أو غير نشط.')],
                    ]);
                }
                $customLabel = $meta['fallback'];
            }

            $lookup ??= $this->buildOptionLookup();
            $created = $this->resolveOrCreateOption($lookup, $meta['category'], $customLabel);
            $validated[$field] = $created->id;
            $validated[$meta['label_col']] = $created->label;
        }

        return $validated;
    }

    public function attachmentRules(): array
    {
        $maxKb = Setting::maxUploadMb() * 1024;
        $exts = implode(',', TreasuryAttachment::ALLOWED_EXTENSIONS);

        return ['file', "max:{$maxKb}", "extensions:{$exts}"];
    }

    /**
     * Validate and normalize one imported spreadsheet row against treasury options (auto-creating missing options).
     * Returns ['_is_opening_balance' => true, 'opening_balance' => float] for opening-balance rows.
     */
    public function validateImportedRow(array $row, array $optionLookup, int $rowNumber, array $presentColumns = []): array
    {
        // Detect "رصيد افتتاحي" / opening balance row cleanly
        $statementRaw = trim((string) ($row['statement'] ?? ''));
        $docRaw = trim((string) ($row['document_number'] ?? ''));
        $notesRaw = trim((string) ($row['notes'] ?? ''));
        $joinedCheck = mb_strtolower($statementRaw . ' ' . $docRaw . ' ' . $notesRaw, 'UTF-8');
        $joinedCheck = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $joinedCheck);
        $joinedCheck = trim(preg_replace('/\s+/u', ' ', $joinedCheck) ?? $joinedCheck);

        $incRaw = $this->cleanNumeric($row['incoming_amount'] ?? '');
        $outRaw = $this->cleanNumeric($row['outgoing_amount'] ?? '');
        $balRaw = $this->cleanNumeric($row['running_balance'] ?? '');

        if (str_contains($joinedCheck, 'رصيد افتتاحي') || str_contains($joinedCheck, 'رصيد إفتتاحي') || str_contains($joinedCheck, 'opening balance')) {
            $openVal = (float) ($incRaw > 0 ? $incRaw : ($balRaw != 0 ? $balRaw : ($outRaw > 0 ? -$outRaw : 0)));
            return [
                '_is_opening_balance' => true,
                'opening_balance'     => round($openVal, 2),
            ];
        }

        $dateRaw = $this->normalizeDigits((string) ($row['entry_date'] ?? ''));
        $dateRaw = trim(preg_replace('/[\x{00A0}\s]+/u', ' ', $dateRaw) ?? $dateRaw);
        if ($dateRaw === '' || preg_match('/^[-–—−ـ]+$/u', $dateRaw) === 1) {
            // Skip trailing/empty/dragged-formula/summary rows with no date and no financial movement
            if ((float) $incRaw == 0.0 && (float) $outRaw == 0.0) {
                return ['_skip' => true];
            }
            if (
                str_contains($joinedCheck, 'اجمالي')
                || str_contains($joinedCheck, 'المجموع')
                || str_contains($joinedCheck, 'total')
            ) {
                return ['_skip' => true];
            }
            throw new \InvalidArgumentException(__('الصف :row: حقل التاريخ مطلوب.', ['row' => $rowNumber]));
        }

        $entryDate = $this->parseSpreadsheetDate($dateRaw);
        if ($entryDate === null) {
            throw new \InvalidArgumentException(__('الصف :row: صيغة التاريخ غير صحيحة.', ['row' => $rowNumber]));
        }

        $textDefaults = [
            'sector'           => __('عام'),
            'management'       => __('عام'),
            'department'       => __('عام'),
            'responsible_name' => __('غير محدد'),
            'executor_name'    => __('غير محدد'),
            'receiver_name'    => '',
        ];

        $data = [
            'entry_date'      => $entryDate,
            'routing'         => mb_substr(trim((string) ($row['routing'] ?? '')), 0, 150) ?: null,
            'statement'       => mb_substr($statementRaw, 0, 255) ?: null,
            'expense_item'    => mb_substr(trim((string) ($row['expense_item'] ?? '')), 0, 150) ?: null,
            'extra_details'   => mb_substr(trim((string) ($row['extra_details'] ?? '')), 0, 500) ?: null,
            'document_number' => mb_substr($docRaw, 0, 150) ?: null,
            'notes'           => $notesRaw !== '' ? $notesRaw : null,
        ];

        foreach ($textDefaults as $field => $fallback) {
            $val = trim((string) ($row[$field] ?? ''));
            if ($field === 'receiver_name' && $val === '') {
                $val = $data['responsible_name'] ?? __('غير محدد');
            }
            $data[$field] = mb_substr($val !== '' ? $val : $fallback, 0, 150);
        }

        if (!is_numeric($incRaw) || !is_numeric($outRaw) || (float) $incRaw < 0 || (float) $outRaw < 0) {
            throw new \InvalidArgumentException(__('الصف :row: الوارد والمنصرف يجب أن يكونا أرقاماً موجبة.', ['row' => $rowNumber]));
        }

        $data['incoming_amount'] = round((float) $incRaw, 2);
        $data['outgoing_amount'] = round((float) $outRaw, 2);

        if ($data['incoming_amount'] <= 0 && $data['outgoing_amount'] <= 0) {
            throw new \InvalidArgumentException(__('الصف :row: يجب أن يكون الوارد أو المنصرف أكبر من صفر.', ['row' => $rowNumber]));
        }

        if ($data['incoming_amount'] > 0 && $data['outgoing_amount'] > 0) {
            throw new \InvalidArgumentException(__('الصف :row: لا يمكن إدخال قيمة في الوارد والمنصرف معاً في نفس السطر.', ['row' => $rowNumber]));
        }

        // Approved & unapproved split amounts
        $appRaw = $this->cleanNumeric($row['approved_amount'] ?? '');
        $unappRaw = $this->cleanNumeric($row['unapproved_amount'] ?? '');
        $hasSplitCols = in_array('approved_amount', $presentColumns, true) || in_array('unapproved_amount', $presentColumns, true);

        if (!is_numeric($appRaw) || !is_numeric($unappRaw) || (float) $appRaw < 0 || (float) $unappRaw < 0) {
            throw new \InvalidArgumentException(__('الصف :row: المبلغ المعتمد وغير المعتمد يجب أن يكونا أرقاماً موجبة.', ['row' => $rowNumber]));
        }

        $appVal = round((float) $appRaw, 2);
        $unappVal = round((float) $unappRaw, 2);

        $statusRaw = mb_strtolower(trim((string) ($row['invoice_status'] ?? '')), 'UTF-8');
        $statusNorm = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $statusRaw);
        $invoiceStatus = 'approved';
        if (in_array($statusNorm, ['unapproved', 'غير معتمد', 'غير معتمده', 'غير_معتمدة', 'pending', 'معلق', 'معلقه'], true)) {
            $invoiceStatus = 'unapproved';
        }

        if ($appVal > 0 || $unappVal > 0) {
            $data['approved_amount'] = $appVal;
            $data['unapproved_amount'] = $unappVal;
            $data['invoice_status'] = ($unappVal > 0 && $appVal <= 0) ? 'unapproved' : 'approved';
        } elseif ($hasSplitCols) {
            // In unified sheet, rows like "وارد خزينة 1" / "عهدة" intentionally leave both split columns empty
            $data['approved_amount'] = 0;
            $data['unapproved_amount'] = 0;
            $data['invoice_status'] = $invoiceStatus;
        } else {
            $lineAmount = $data['outgoing_amount'] > 0 ? $data['outgoing_amount'] : $data['incoming_amount'];
            $data['approved_amount'] = $invoiceStatus === 'approved' ? $lineAmount : 0;
            $data['unapproved_amount'] = $invoiceStatus === 'unapproved' ? $lineAmount : 0;
            $data['invoice_status'] = $invoiceStatus;
        }

        $optionFields = [
            'nubar_party'    => ['id_col' => 'nubar_party_id', 'label_col' => 'nubar_party_label', 'fallback' => __('الخزنة')],
            'client_party'   => ['id_col' => 'client_party_id', 'label_col' => 'client_party_label', 'fallback' => $data['notes'] ? mb_substr($data['notes'], 0, 150) : __('عام')],
            'account_name'   => ['id_col' => 'account_name_id', 'label_col' => 'account_name_label', 'fallback' => __('عام')],
            'payment_method' => ['id_col' => 'payment_method_id', 'label_col' => 'payment_method_label', 'fallback' => __('نقدا')],
        ];

        $data['_ensure_options'] = [
            'routing'      => $data['routing'],
            'sector'       => $data['sector'],
            'management'   => $data['management'],
            'department'   => $data['department'],
            'expense_item' => $data['expense_item'],
        ];
        $data['_missing_options'] = [];

        foreach ($optionFields as $category => $meta) {
            $labelInput = trim((string) ($row[$category] ?? ''));
            if ($labelInput === '') {
                $labelInput = $meta['fallback'];
            }

            $key = mb_strtolower($labelInput, 'UTF-8');
            /** @var TreasuryOption|null $opt */
            $opt = $optionLookup[$category][$key] ?? null;
            if ($opt) {
                $data[$meta['id_col']] = $opt->id;
                $data[$meta['label_col']] = $opt->label;
            } else {
                $cleanLabel = mb_substr($labelInput, 0, 150);
                $data[$meta['id_col']] = null;
                $data[$meta['label_col']] = $cleanLabel;
                $data['_missing_options'][$category] = $cleanLabel;
            }
        }

        return $data;
    }

    private function parseSpreadsheetDate(string $dateRaw): ?string
    {
        if (is_numeric($dateRaw)) {
            try {
                return Carbon::create(1899, 12, 30)->addDays((int) floor((float) $dateRaw))->format('Y-m-d');
            } catch (\Throwable) {
                return null;
            }
        }

        $clean = str_replace(['\\', '.'], '/', trim($dateRaw));
        foreach (['Y/m/d', 'Y-m-d', 'Y/n/j', 'Y-n-j', 'd/m/Y', 'j/n/Y', 'd-m-Y', 'm/d/Y', 'n/j/Y'] as $fmt) {
            try {
                $dt = Carbon::createFromFormat($fmt, $clean);
                if ($dt !== false) {
                    return $dt->format('Y-m-d');
                }
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($dateRaw)->format('Y-m-d');
        } catch (\Throwable) {
            return null;
        }
    }

    public function buildOptionLookup(): array
    {
        $lookup = [];
        foreach (TreasuryOption::all() as $opt) {
            $lookup[$opt->category][mb_strtolower(trim($opt->label), 'UTF-8')] = $opt;
            if (filled($opt->label_en)) {
                $lookup[$opt->category][mb_strtolower(trim($opt->label_en), 'UTF-8')] = $opt;
            }
        }
        return $lookup;
    }

    public function resolveOrCreateOption(array &$lookup, string $category, string $label): TreasuryOption
    {
        $clean = mb_substr(trim($label), 0, 150);
        $key = mb_strtolower($clean, 'UTF-8');

        if (isset($lookup[$category][$key])) {
            /** @var TreasuryOption $existing */
            $existing = $lookup[$category][$key];
            if (!$existing->is_active) {
                $existing->update(['is_active' => true]);
            }
            return $existing;
        }

        $opt = TreasuryOption::create([
            'category'   => $category,
            'label'      => $clean,
            'sort_order' => 0,
            'is_active'  => true,
        ]);

        $lookup[$category][$key] = $opt;

        return $opt;
    }
}
