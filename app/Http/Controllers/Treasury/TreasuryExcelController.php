<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Services\TreasuryExcelService;
use App\Services\TreasuryFieldValidator;
use App\Services\UserDirectoryRegistrar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Handles Excel/CSV export, template generation, and validated bulk import for treasury rows.
 */
class TreasuryExcelController extends Controller
{
    public function export(Request $request, TreasuryExcelService $excel)
    {
        $sheetId = $request->query('sheet_id');
        $sheet = $sheetId ? TreasurySheet::find($sheetId) : TreasurySheet::orderByRaw("CASE WHEN sheet_type = 'main' THEN 0 ELSE 1 END")->orderBy('id')->first();
        $isToday = $request->boolean('today');
        $todayStr = now()->toDateString();
        $dateFrom = $isToday ? $todayStr : $request->query('date_from');
        $dateTo = $isToday ? $todayStr : $request->query('date_to');

        $lines = TreasuryLine::query()
            ->when($sheetId, fn ($q) => $q->where('sheet_id', $sheetId))
            ->when(filled($dateFrom), fn ($q) => $q->whereDate('entry_date', '>=', $dateFrom))
            ->when(filled($dateTo), fn ($q) => $q->whereDate('entry_date', '<=', $dateTo))
            ->when($request->filled('routing'), fn ($q) => $q->where('routing', $request->query('routing')))
            ->when($request->filled('sector'), fn ($q) => $q->where('sector', $request->query('sector')))
            ->when($request->filled('management'), fn ($q) => $q->where('management', $request->query('management')))
            ->when($request->filled('department'), fn ($q) => $q->where('department', $request->query('department')))
            ->when($request->filled('expense_item'), fn ($q) => $q->where('expense_item', $request->query('expense_item')))
            ->when(in_array($request->query('invoice_status'), [TreasuryLine::INVOICE_APPROVED, TreasuryLine::INVOICE_UNAPPROVED], true), fn ($q) => $q->where('invoice_status', $request->query('invoice_status')))
            ->when($request->filled('nubar_party_id'), fn ($q) => $q->where('nubar_party_id', $request->query('nubar_party_id')))
            ->when($request->filled('client_party_id'), fn ($q) => $q->where('client_party_id', $request->query('client_party_id')))
            ->when($request->filled('account_name_id'), fn ($q) => $q->where('account_name_id', $request->query('account_name_id')))
            ->when($request->filled('payment_method_id'), fn ($q) => $q->where('payment_method_id', $request->query('payment_method_id')))
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = '%' . addcslashes(trim((string) $request->query('q')), '%_\\') . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('routing', 'like', $term)
                        ->orWhere('statement', 'like', $term)
                        ->orWhere('sector', 'like', $term)
                        ->orWhere('management', 'like', $term)
                        ->orWhere('department', 'like', $term)
                        ->orWhere('expense_item', 'like', $term)
                        ->orWhere('responsible_name', 'like', $term)
                        ->orWhere('executor_name', 'like', $term)
                        ->orWhere('receiver_name', 'like', $term)
                        ->orWhere('extra_details', 'like', $term)
                        ->orWhere('document_number', 'like', $term)
                        ->orWhere('notes', 'like', $term);
                });
            })
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $tmp = tempnam(sys_get_temp_dir(), 'treasury_export_') . '.xlsx';
        $excel->exportLines($lines, $tmp, $sheet);

        ActivityLog::record('treasury_exported', null, [
            'count' => $lines->count(),
            'today' => $isToday,
        ]);

        $filename = ($isToday ? 'treasury-today-' : 'treasury-ledger-') . $todayStr . '.xlsx';

        return response()->download($tmp, $filename)->deleteFileAfterSend(true);
    }

    public function template(Request $request, TreasuryExcelService $excel)
    {
        $sheetId = $request->query('sheet_id');
        $sheet = $sheetId ? TreasurySheet::find($sheetId) : null;
        $tmp = tempnam(sys_get_temp_dir(), 'treasury_tpl_') . '.xlsx';
        $excel->exportTemplate($tmp, $sheet);

        return response()->download($tmp, 'treasury-import-template.xlsx')->deleteFileAfterSend(true);
    }

    public function import(Request $request, TreasuryExcelService $excel, TreasuryFieldValidator $validator, UserDirectoryRegistrar $userRegistrar)
    {
        $request->validate([
            'sheet_id' => 'nullable|exists:treasury_sheets,id',
            'file'     => 'required|file|extensions:xlsx,csv|max:10240',
        ]);

        $uploaded = $request->file('file');
        $presentColumns = [];
        $rows = $excel->parseUploadedFile($uploaded->getRealPath(), $uploaded->getClientOriginalExtension(), $presentColumns);

        if (!$rows) {
            return back()->withErrors(['file' => __('الملف فارغ أو الأعمدة غير مطابقة للنموذج.')]);
        }

        $lookup = $validator->buildOptionLookup();
        $sheet = $request->input('sheet_id')
            ? TreasurySheet::find($request->input('sheet_id'))
            : TreasurySheet::orderByDesc('id')->first();
        if (!$sheet) {
            $sheet = TreasurySheet::create([
                'title'           => __('الخزينة الرئيسية'),
                'sheet_type'      => TreasurySheet::TYPE_MAIN,
                'opening_balance' => 0,
                'currency'        => 'EGP',
                'status'          => 'open',
                'created_by'      => $request->user()->id,
            ]);
        }
        $sheetId = $sheet->id;

        $prepared = [];
        $errors = [];
        $skippedCount = 0;
        $openingBalanceDetected = null;

        foreach ($rows as $row) {
            try {
                $item = $validator->validateImportedRow($row['data'], $lookup, $row['row_number'], $presentColumns);
                if (!empty($item['_skip'])) {
                    $skippedCount++;
                    continue;
                }
                if (!empty($item['_is_opening_balance'])) {
                    $openingBalanceDetected = (float) ($item['opening_balance'] ?? 0);
                    continue;
                }
                $prepared[] = $item;
            } catch (\InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
                if (count($errors) >= 15) {
                    break;
                }
            }
        }

        if ($errors) {
            return back()->withErrors($errors);
        }

        $newUsersCount = 0;
        $updatedOpening = false;

        DB::transaction(function () use (&$prepared, &$lookup, $sheet, $sheetId, $request, $validator, $userRegistrar, &$newUsersCount, $openingBalanceDetected, &$updatedOpening) {
            if ($openingBalanceDetected !== null && (float) $sheet->opening_balance == 0.0 && $sheet->lines()->count() === 0) {
                $sheet->update(['opening_balance' => $openingBalanceDetected]);
                $updatedOpening = true;
            }

            $userId = $request->user()->id;
            $userCache = [];
            $metaCols = [
                'nubar_party'    => ['id_col' => 'nubar_party_id', 'label_col' => 'nubar_party_label'],
                'client_party'   => ['id_col' => 'client_party_id', 'label_col' => 'client_party_label'],
                'account_name'   => ['id_col' => 'account_name_id', 'label_col' => 'account_name_label'],
                'payment_method' => ['id_col' => 'payment_method_id', 'label_col' => 'payment_method_label'],
            ];

            foreach ($prepared as $item) {
                foreach ($item['_ensure_options'] ?? [] as $cat => $val) {
                    if (filled($val)) {
                        $validator->resolveOrCreateOption($lookup, $cat, (string) $val);
                    }
                }

                foreach ($item['_missing_options'] ?? [] as $cat => $val) {
                    if (isset($metaCols[$cat]) && filled($val)) {
                        $opt = $validator->resolveOrCreateOption($lookup, $cat, (string) $val);
                        $item[$metaCols[$cat]['id_col']] = $opt->id;
                        $item[$metaCols[$cat]['label_col']] = $opt->label;
                    }
                }

                foreach (['responsible_name', 'executor_name', 'receiver_name'] as $personCol) {
                    $personName = trim((string) ($item[$personCol] ?? ''));
                    if ($personName !== '' && $personName !== __('غير محدد')) {
                        $userRegistrar->ensureByName($personName, $userCache, $newUsersCount);
                    }
                }

                unset($item['_ensure_options'], $item['_missing_options']);

                TreasuryLine::create(array_merge($item, [
                    'sheet_id'   => $sheetId,
                    'created_by' => $userId,
                ]));
            }
        });

        ActivityLog::record('treasury_imported', null, [
            'count'     => count($prepared),
            'new_users' => $newUsersCount,
        ]);

        $msg = __('تم استيراد :count سطر بنجاح.', ['count' => count($prepared)]);
        if ($updatedOpening && $openingBalanceDetected !== null) {
            $msg .= ' ' . __('وتم تحديث الرصيد الافتتاحي إلى :val.', ['val' => number_format($openingBalanceDetected, 2, '.', '')]);
        }
        if ($newUsersCount > 0) {
            $msg .= ' ' . __('وتم تسجيل :users مستخدم جديد.', ['users' => $newUsersCount]);
        }
        if ($skippedCount > 0) {
            $msg .= ' ' . __('وتم تجاهل :skipped صف بدون تاريخ أو حركة (صفوف فارغة أو إجماليات).', ['skipped' => $skippedCount]);
        }

        return back()->with('success', $msg);
    }
}
