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

    /**
     * Validate a web request payload for creating or updating a treasury line.
     */
    public function validateLinePayload(array $input): array
    {
        $incClean = trim(str_replace([',', ' '], '', (string) ($input['incoming_amount'] ?? '')));
        $outClean = trim(str_replace([',', ' '], '', (string) ($input['outgoing_amount'] ?? '')));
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
            'invoice_status'     => 'nullable|in:approved,unapproved',
            'incoming_amount'    => 'nullable|numeric|min:0|max:999999999999.99',
            'outgoing_amount'    => 'nullable|numeric|min:0|max:999999999999.99',
            'nubar_party_id'     => 'required|integer|exists:treasury_options,id',
            'client_party_id'    => 'required|integer|exists:treasury_options,id',
            'account_name_id'    => 'required|integer|exists:treasury_options,id',
            'payment_method_id'  => 'required|integer|exists:treasury_options,id',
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

        foreach ($optionCategories as $field => $meta) {
            $opt = TreasuryOption::where('id', $validated[$field])
                ->where('category', $meta['category'])
                ->where('is_active', true)
                ->first();

            if (!$opt) {
                throw ValidationException::withMessages([
                    $field => [__('الاختيار المحدد غير متاح أو غير نشط.')],
                ]);
            }
            $validated[$meta['label_col']] = $opt->label;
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
     * Validate and normalize one imported spreadsheet row against active treasury options.
     */
    public function validateImportedRow(array $row, array $optionLookup, int $rowNumber): array
    {
        $dateRaw = trim((string) ($row['entry_date'] ?? ''));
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

        $requiredText = [
            'sector'           => __('القطاع'),
            'management'       => __('الإدارة'),
            'department'       => __('القسم'),
            'responsible_name' => __('اسم المسؤول'),
            'executor_name'    => __('اسم المنفذ'),
            'receiver_name'    => __('اسم المستقبل'),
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

        foreach ($requiredText as $field => $label) {
            $val = trim((string) ($row[$field] ?? ''));
            if ($val === '') {
                throw new \InvalidArgumentException(__('الصف :row: حقل :field مطلوب.', ['row' => $rowNumber, 'field' => $label]));
            }
            $data[$field] = mb_substr($val, 0, 150);
        }

        $incClean = trim(str_replace([',', ' '], '', (string) ($row['incoming_amount'] ?? '')));
        $outClean = trim(str_replace([',', ' '], '', (string) ($row['outgoing_amount'] ?? '')));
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
            'nubar_party'    => ['id_col' => 'nubar_party_id', 'label_col' => 'nubar_party_label', 'title' => __('جهة صرف/استلام نوبار')],
            'client_party'   => ['id_col' => 'client_party_id', 'label_col' => 'client_party_label', 'title' => __('جهة صرف/استلام العميل')],
            'account_name'   => ['id_col' => 'account_name_id', 'label_col' => 'account_name_label', 'title' => __('اسم الحساب')],
            'payment_method' => ['id_col' => 'payment_method_id', 'label_col' => 'payment_method_label', 'title' => __('طريقة الدفع')],
        ];

        foreach ($optionFields as $category => $meta) {
            $labelInput = trim((string) ($row[$category] ?? ''));
            if ($labelInput === '') {
                throw new \InvalidArgumentException(__('الصف :row: حقل :field مطلوب.', ['row' => $rowNumber, 'field' => $meta['title']]));
            }

            $key = mb_strtolower($labelInput, 'UTF-8');
            /** @var TreasuryOption|null $opt */
            $opt = $optionLookup[$category][$key] ?? null;
            if (!$opt) {
                throw new \InvalidArgumentException(__('الصف :row: القيمة «:val» غير مضافة في إعدادات :field.', [
                    'row'   => $rowNumber,
                    'val'   => $labelInput,
                    'field' => $meta['title'],
                ]));
            }

            $data[$meta['id_col']] = $opt->id;
            $data[$meta['label_col']] = $opt->label;
        }

        return $data;
    }

    public function buildOptionLookup(): array
    {
        $lookup = [];
        foreach (TreasuryOption::active()->get() as $opt) {
            $lookup[$opt->category][mb_strtolower(trim($opt->label), 'UTF-8')] = $opt;
            if (filled($opt->label_en)) {
                $lookup[$opt->category][mb_strtolower(trim($opt->label_en), 'UTF-8')] = $opt;
            }
        }
        return $lookup;
    }
}
