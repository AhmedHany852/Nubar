<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Services\TreasuryExcelService;
use App\Services\TreasuryFieldValidator;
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
        $lines = TreasuryLine::query()
            ->when($sheetId, fn ($q) => $q->where('sheet_id', $sheetId))
            ->when($request->filled('date_from'), fn ($q) => $q->whereDate('entry_date', '>=', $request->query('date_from')))
            ->when($request->filled('date_to'), fn ($q) => $q->whereDate('entry_date', '<=', $request->query('date_to')))
            ->when($request->filled('nubar_party_id'), fn ($q) => $q->where('nubar_party_id', $request->query('nubar_party_id')))
            ->when($request->filled('client_party_id'), fn ($q) => $q->where('client_party_id', $request->query('client_party_id')))
            ->when($request->filled('account_name_id'), fn ($q) => $q->where('account_name_id', $request->query('account_name_id')))
            ->when($request->filled('payment_method_id'), fn ($q) => $q->where('payment_method_id', $request->query('payment_method_id')))
            ->orderBy('entry_date')
            ->orderBy('id')
            ->get();

        $tmp = tempnam(sys_get_temp_dir(), 'treasury_export_') . '.xlsx';
        $excel->exportLines($lines, $tmp);

        ActivityLog::record('treasury_exported', null, ['count' => $lines->count()]);

        return response()->download($tmp, 'treasury-ledger-' . now()->format('Y-m-d') . '.xlsx')->deleteFileAfterSend(true);
    }

    public function template(TreasuryExcelService $excel)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'treasury_tpl_') . '.xlsx';
        $excel->exportTemplate($tmp);

        return response()->download($tmp, 'treasury-import-template.xlsx')->deleteFileAfterSend(true);
    }

    public function import(Request $request, TreasuryExcelService $excel, TreasuryFieldValidator $validator)
    {
        $request->validate([
            'sheet_id' => 'nullable|exists:treasury_sheets,id',
            'file'     => 'required|file|extensions:xlsx,csv|max:10240',
        ]);

        $uploaded = $request->file('file');
        $rows = $excel->parseUploadedFile($uploaded->getRealPath(), $uploaded->getClientOriginalExtension());

        if (!$rows) {
            return back()->withErrors(['file' => __('الملف فارغ أو الأعمدة غير مطابقة للنموذج.')]);
        }

        $lookup = $validator->buildOptionLookup();
        $sheetId = $request->input('sheet_id') ?: TreasurySheet::orderByDesc('id')->value('id');
        $prepared = [];
        $errors = [];

        foreach ($rows as $row) {
            try {
                $prepared[] = $validator->validateImportedRow($row['data'], $lookup, $row['row_number']);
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

        DB::transaction(function () use ($prepared, $sheetId, $request) {
            $userId = $request->user()->id;
            foreach ($prepared as $item) {
                TreasuryLine::create(array_merge($item, [
                    'sheet_id'   => $sheetId,
                    'created_by' => $userId,
                ]));
            }
        });

        ActivityLog::record('treasury_imported', null, ['count' => count($prepared)]);
        return back()->with('success', __('تم استيراد :count سطر بنجاح.', ['count' => count($prepared)]));
    }
}
