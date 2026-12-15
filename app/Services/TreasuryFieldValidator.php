<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryOption;
use Carbon\Carbon;
use Illuminate\Support\Collection;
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

    /**
     * Validate a web request payload for creating or updating a treasury line.
     */
    public function validateLinePayload(array $input): array
    {
        $incClean = trim(str_replace([',', ' '], '', $this->normalizeDigits((string) ($input['incoming_amount'] ?? ''))));
        $outClean = trim(str_replace([',', ' '], '', $this->normalizeDigits((string) ($input['outgoing_amount'] ?? ''))));
        $input['incoming_amount'] = $incClean === '' ? '0' : $incClean;
        $input['outgoing_amount'] = $outClean === '' ? '0' : $outClean;

        $rules = [
            'sheet_id'           => 'nullable|exists:treasury_sheets,id',
            'entry_date'         => 'required|date',
            'sector'             => 'required|string|max:150',
            'management'         => 'required|string|max:150',
            'department'         => 'required|string|max:150',
            'responsible_name'   => 'required|string|max:150',
            'executor_name'      => 'required|string|max:150',
            'receiver_name'      => 'required|string|max:150',
            'document_number'    => 'nullable|string|max:150',
            'invoice_status'     => 'required|in:approved,unapproved',
            'incoming_amount'    => 'nullable|numeric|min:0|max:999999999999.99',
            'outgoing_amount'    => 'nullable|numeric|min:0|max:999999999999.99',
            'nubar_party_id'     => 'nullable|integer',
            'client_party_id'    => 'nullable|integer',
            'account_name_id'    => 'nullable|integer',
            'payment_method_id'  => 'nullable|integer',
            'nubar_party_label'  => 'nullable|string|max:150',
            'client_party_label' => 'nullable|string|max:150',
            'account_name_label' => 'nullable|string|max:150',
            'payment_method_label' => 'nullable|string|max:150',
            'notes'              => 'nullable|string|max:2000',
            'treasury_docs'      => 'nullable|array',
            'treasury_docs.*'    => $this->attachmentRules(),
            'received_docs'      => 'nullable|array',
            'received_docs.*'    => $this->attachmentRules(),
        ];

        $validated = Validator::make($input, $rules)->validate();

        $validated['incoming_amount'] = round((float) ($validated['incoming_amount'] ?? 0), 2);
        $validated['outgoing_amount'] = round((float) ($validated['outgoing_amount'] ?? 0), 2);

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

        $optionCategories = [
            'nubar_party_id'    => ['category' => 'nubar_party', 'label_col' => 'nubar_party_label'],
            'client_party_id'   => ['category' => 'client_party', 'label_col' => 'client_party_label'],
            'account_name_id'   => ['category' => 'account_name', 'label_col' => 'account_name_label'],
            'payment_method_id' => ['category' => 'payment_method', 'label_col' => 'payment_method_label'],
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
                throw ValidationException::withMessages([
                    $field => [__('الاختيار المحدد غير متاح أو غير نشط.')],
                ]);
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
     */
    public function validateImportedRow(array $row, array $optionLookup, int $rowNumber): array
    {
        $dateRaw = trim($this->normalizeDigits((string) ($row['entry_date'] ?? '')));
        if ($dateRaw === '') {
            throw new \InvalidArgumentException(__('الصف :row: حقل التاريخ مطلوب.', ['row' => $rowNumber]));
        }

        try {
            $entryDate = is_numeric($dateRaw)
                ? Carbon::create(1899, 12, 30)->addDays((int) floor((float) $dateRaw))->format('Y-m-d')
                : Carbon::parse($dateRaw)->format('Y-m-d');
        } catch (\Throwable) {
            throw new \InvalidArgumentException(__('الصف :row: صيغة التاريخ غير صحيحة.', ['row' => $rowNumber]));
        }

        $textDefaults = [
            'sector'           => __('عام'),
            'management'       => __('عام'),
            'department'       => __('عام'),
            'responsible_name' => __('غير محدد'),
            'executor_name'    => __('غير محدد'),
            'receiver_name'    => __('غير محدد'),
        ];

        $statusRaw = mb_strtolower(trim((string) ($row['invoice_status'] ?? '')), 'UTF-8');
        $statusNorm = str_replace(['أ', 'إ', 'آ', 'ة', 'ى'], ['ا', 'ا', 'ا', 'ه', 'ي'], $statusRaw);
        $invoiceStatus = 'approved';
        if (in_array($statusNorm, ['unapproved', 'غير معتمد', 'غير معتمده', 'غير_معتمدة', 'pending', 'معلق', 'معلقه'], true)) {
            $invoiceStatus = 'unapproved';
        }

        $data = [
            'entry_date'      => $entryDate,
            'document_number' => trim((string) ($row['document_number'] ?? '')) ?: null,
            'invoice_status'  => $invoiceStatus,
            'notes'           => trim((string) ($row['notes'] ?? '')) ?: null,
        ];

        foreach ($textDefaults as $field => $fallback) {
            $val = trim((string) ($row[$field] ?? ''));
            $data[$field] = mb_substr($val !== '' ? $val : $fallback, 0, 150);
        }

        $incClean = trim(str_replace([',', ' '], '', $this->normalizeDigits((string) ($row['incoming_amount'] ?? ''))));
        $outClean = trim(str_replace([',', ' '], '', $this->normalizeDigits((string) ($row['outgoing_amount'] ?? ''))));
        $incRaw = $incClean === '' ? '0' : $incClean;
        $outRaw = $outClean === '' ? '0' : $outClean;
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

        $optionFields = [
            'nubar_party'    => ['id_col' => 'nubar_party_id', 'label_col' => 'nubar_party_label', 'fallback' => __('الخزنة')],
            'client_party'   => ['id_col' => 'client_party_id', 'label_col' => 'client_party_label', 'fallback' => __('عام')],
            'account_name'   => ['id_col' => 'account_name_id', 'label_col' => 'account_name_label', 'fallback' => __('الصندوق الرئيسي')],
            'payment_method' => ['id_col' => 'payment_method_id', 'label_col' => 'payment_method_label', 'fallback' => __('نقدي')],
        ];

        $data['_ensure_options'] = [
            'sector'     => $data['sector'],
            'management' => $data['management'],
            'department' => $data['department'],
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
