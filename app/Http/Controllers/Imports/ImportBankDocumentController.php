<?php

namespace App\Http\Controllers\Imports;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ImportBankDocument;
use App\Models\ImportShipment;
use App\Models\ImportSupplier;
use App\Models\Setting;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportBankDocumentController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $docType = $request->query('doc_type');
        $status = $request->query('status');
        $shipmentFilter = $request->query('shipment_id');

        $query = ImportBankDocument::query()
            ->with(['shipment.supplier', 'supplier', 'treasurySheet', 'creator'])
            ->when($q !== '', function ($qry) use ($q) {
                $term = '%' . addcslashes($q, '%_\\') . '%';
                $qry->where(function ($sub) use ($term) {
                    $sub->where('doc_code', 'like', $term)
                        ->orWhere('reference_no', 'like', $term)
                        ->orWhere('bank_name', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('shipment', fn ($s) => $s->where('shipment_code', 'like', $term)->orWhere('title', 'like', $term)->orWhere('bl_number', 'like', $term))
                        ->orWhereHas('supplier', fn ($sp) => $sp->where('name', 'like', $term)->orWhere('name_en', 'like', $term));
                });
            })
            ->when(filled($docType), fn ($qry) => $qry->where('doc_type', $docType))
            ->when(filled($status), fn ($qry) => $qry->where('status', $status))
            ->when($shipmentFilter === 'unlinked', fn ($qry) => $qry->whereNull('shipment_id'))
            ->when($shipmentFilter !== null && $shipmentFilter !== '' && $shipmentFilter !== 'unlinked', fn ($qry) => $qry->where('shipment_id', $shipmentFilter))
            ->latest('id');

        $documents = $query->paginate(30)->withQueryString();

        $soonDate = now()->addDays(14)->toDateString();
        $agg = ImportBankDocument::where('status', '!=', 'cancelled')->selectRaw("
            COUNT(*) as total_count,
            SUM(CASE WHEN status NOT IN ('settled', 'endorsed', 'cancelled') THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN shipment_id IS NULL THEN 1 ELSE 0 END) as unlinked_count,
            SUM(CASE WHEN status NOT IN ('settled', 'endorsed', 'cancelled') AND expiry_date IS NOT NULL AND expiry_date <= ? THEN 1 ELSE 0 END) as expiring_count,
            COALESCE(SUM(amount_local), 0) as total_local,
            COALESCE(SUM(bank_fees_local), 0) as total_fees_local
        ", [$soonDate])->first();

        $summary = [
            'total_count'      => (int) ($agg->total_count ?? 0),
            'active_count'     => (int) ($agg->active_count ?? 0),
            'unlinked_count'   => (int) ($agg->unlinked_count ?? 0),
            'expiring_count'   => (int) ($agg->expiring_count ?? 0),
            'total_local'      => round((float) ($agg->total_local ?? 0), 2),
            'total_fees_local' => round((float) ($agg->total_fees_local ?? 0), 2),
        ];

        $shipments = ImportShipment::with('supplier')->orderByDesc('id')->limit(150)->get();
        $suppliers = ImportSupplier::where('is_active', true)->orderBy('name')->get();
        $sheets = $request->user()->canAccessTreasury() ? TreasurySheet::orderBy('id')->get() : collect();
        $config = Setting::importsConfig();

        return view('imports.bank_documents', compact(
            'documents', 'summary', 'shipments', 'suppliers', 'sheets', 'config'
        ));
    }

    public function store(Request $request)
    {
        $data = $this->validateDoc($request);
        $config = Setting::importsConfig();

        $shipment = !empty($data['shipment_id']) ? ImportShipment::find($data['shipment_id']) : null;
        $supplierId = $data['supplier_id'] ?? $shipment?->supplier_id;
        $currency = strtoupper((string) ($data['currency'] ?: ($shipment?->currency ?? $config['default_currency'])));
        $rate = max(0.0001, (float) ($data['exchange_rate'] ?? ($shipment?->exchange_rate ?? $config['default_exchange_rate'])));
        $amountFx = (float) ($data['amount_fx'] ?? 0);
        $amountLocal = round($amountFx * $rate, 2);
        $feesLocal = round((float) ($data['bank_fees_local'] ?? 0), 2);

        $uploadedMeta = $this->handleUpload($request);
        if (isset($uploadedMeta['error'])) {
            return back()->withErrors(['file' => $uploadedMeta['error']]);
        }

        $postToTreasury = $request->boolean('post_to_treasury')
            && $request->user()->canAccessTreasury()
            && !empty($data['treasury_sheet_id']);

        DB::transaction(function () use ($request, $data, $shipment, $supplierId, $currency, $rate, $amountFx, $amountLocal, $feesLocal, $uploadedMeta, $postToTreasury) {
            $doc = ImportBankDocument::create([
                'doc_code'          => ImportBankDocument::nextCode(),
                'shipment_id'       => $shipment?->id,
                'supplier_id'       => $supplierId,
                'doc_type'          => $data['doc_type'],
                'payment_method'    => $data['payment_method'] ?? 'LC',
                'status'            => $data['status'] ?? 'submitted',
                'bank_name'         => $data['bank_name'],
                'branch_name'       => $data['branch_name'] ?? null,
                'reference_no'      => $data['reference_no'] ?? null,
                'currency'          => $currency,
                'amount_fx'         => $amountFx,
                'exchange_rate'     => $rate,
                'amount_local'      => $amountLocal,
                'bank_fees_local'   => $feesLocal,
                'issue_date'        => $data['issue_date'] ?? now()->toDateString(),
                'expiry_date'       => $data['expiry_date'] ?? null,
                'settlement_date'   => $data['settlement_date'] ?? null,
                'file_name'         => $uploadedMeta['name'] ?? null,
                'file_path'         => $uploadedMeta['path'] ?? null,
                'file_mime'         => $uploadedMeta['mime'] ?? null,
                'file_size'         => $uploadedMeta['size'] ?? 0,
                'treasury_sheet_id' => $postToTreasury ? $data['treasury_sheet_id'] : null,
                'notes'             => $data['notes'] ?? null,
                'created_by'        => $request->user()->id,
            ]);

            if ($shipment && $request->boolean('sync_fees_to_shipment') && $feesLocal > 0) {
                $shipment->other_costs_amount = round((float) $shipment->other_costs_amount + $feesLocal, 2);
                $shipment->recalculateLandedCost(false);
            }

            if ($postToTreasury) {
                $this->createTreasuryLineForBankDoc($request->user(), $doc, (int) $data['treasury_sheet_id']);
            }

            ActivityLog::record('import_bank_saved', null, [
                'name' => $doc->doc_code . ' - ' . $doc->bank_name . ($doc->reference_no ? ' (' . $doc->reference_no . ')' : ''),
            ]);
        });

        return back()->with('success', $postToTreasury
            ? __('تم حفظ المستند البنكي وترحيله ليومية الخزنة بنجاح')
            : __('تم تسجيل المستند البنكي بنجاح'));
    }

    public function update(Request $request, ImportBankDocument $bankDocument)
    {
        $data = $this->validateDoc($request);

        $shipment = !empty($data['shipment_id']) ? ImportShipment::find($data['shipment_id']) : null;
        $supplierId = $data['supplier_id'] ?? $shipment?->supplier_id ?? $bankDocument->supplier_id;
        $currency = strtoupper((string) ($data['currency'] ?: $bankDocument->currency));
        $rate = max(0.0001, (float) ($data['exchange_rate'] ?? $bankDocument->exchange_rate));
        $amountFx = (float) ($data['amount_fx'] ?? 0);
        $amountLocal = round($amountFx * $rate, 2);

        $uploadedMeta = $this->handleUpload($request);
        if (isset($uploadedMeta['error'])) {
            return back()->withErrors(['file' => $uploadedMeta['error']]);
        }

        $updates = [
            'shipment_id'     => $shipment?->id,
            'supplier_id'     => $supplierId,
            'doc_type'        => $data['doc_type'],
            'payment_method'  => $data['payment_method'] ?? $bankDocument->payment_method,
            'status'          => $data['status'] ?? $bankDocument->status,
            'bank_name'       => $data['bank_name'],
            'branch_name'     => $data['branch_name'] ?? null,
            'reference_no'    => $data['reference_no'] ?? null,
            'currency'        => $currency,
            'amount_fx'       => $amountFx,
            'exchange_rate'   => $rate,
            'amount_local'    => $amountLocal,
            'bank_fees_local' => round((float) ($data['bank_fees_local'] ?? 0), 2),
            'issue_date'      => $data['issue_date'] ?? null,
            'expiry_date'     => $data['expiry_date'] ?? null,
            'settlement_date' => $data['settlement_date'] ?? null,
            'notes'           => $data['notes'] ?? null,
        ];

        if (!empty($uploadedMeta['path'])) {
            if ($bankDocument->file_path) {
                $old = ltrim(str_replace('\\', '/', $bankDocument->file_path), '/');
                if (!str_contains($old, '..') && Storage::disk('local')->exists($old)) {
                    Storage::disk('local')->delete($old);
                }
            }
            $updates['file_name'] = $uploadedMeta['name'];
            $updates['file_path'] = $uploadedMeta['path'];
            $updates['file_mime'] = $uploadedMeta['mime'];
            $updates['file_size'] = $uploadedMeta['size'];
        }

        $bankDocument->update($updates);

        ActivityLog::record('import_bank_saved', null, [
            'name' => $bankDocument->doc_code . ' - ' . $bankDocument->bank_name,
        ]);

        return back()->with('success', __('تم تحديث بيانات المستند البنكي'));
    }

    public function linkShipment(Request $request, ImportBankDocument $bankDocument)
    {
        $data = $request->validate([
            'shipment_id' => 'nullable|exists:import_shipments,id',
        ]);

        $shipment = !empty($data['shipment_id']) ? ImportShipment::find($data['shipment_id']) : null;
        $bankDocument->update([
            'shipment_id' => $shipment?->id,
            'supplier_id' => $bankDocument->supplier_id ?? $shipment?->supplier_id,
        ]);

        ActivityLog::record('import_bank_linked', null, [
            'name' => $bankDocument->doc_code . ' -> ' . ($shipment?->shipment_code ?? __('غير مربوط')),
        ]);

        return back()->with('success', $shipment
            ? __('تم ربط المستند البنكي بالشحنة بنجاح')
            : __('تم فك ارتباط المستند البنكي بالشحنة'));
    }

    public function postToTreasury(Request $request, ImportBankDocument $bankDocument)
    {
        abort_unless($request->user()->canAccessTreasury(), 403);
        abort_if($bankDocument->treasury_line_id !== null, 422, __('تم ترحيل هذا المستند للخزنة مسبقاً.'));

        $data = $request->validate([
            'treasury_sheet_id' => 'required|exists:treasury_sheets,id',
        ]);

        DB::transaction(function () use ($request, $bankDocument, $data) {
            $this->createTreasuryLineForBankDoc($request->user(), $bankDocument, (int) $data['treasury_sheet_id']);
        });

        ActivityLog::record('import_bank_treasury', null, [
            'name' => $bankDocument->doc_code . ' - ' . $bankDocument->bank_name,
        ]);

        return back()->with('success', __('تم ترحيل قيمة/عمولة المستند البنكي للخزنة بنجاح'));
    }

    public function download(ImportBankDocument $bankDocument)
    {
        abort_if(empty($bankDocument->file_path), 404);

        $clean = ltrim(str_replace('\\', '/', $bankDocument->file_path), '/');
        abort_if(str_contains($clean, '..') || !Storage::disk('local')->exists($clean), 404);

        $safeName = str_replace(["\r", "\n", '"', '/'], '_', (string) $bankDocument->file_name);

        return response()->download(Storage::disk('local')->path($clean), $safeName ?: ($bankDocument->doc_code . '.pdf'), [
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(ImportBankDocument $bankDocument)
    {
        abort_if($bankDocument->treasury_line_id !== null, 422, __('لا يمكن حذف مستند بنكي مُرحّل للخزنة قبل مراجعة قيد الخزنة.'));

        if ($bankDocument->file_path) {
            $clean = ltrim(str_replace('\\', '/', $bankDocument->file_path), '/');
            if (!str_contains($clean, '..') && Storage::disk('local')->exists($clean)) {
                Storage::disk('local')->delete($clean);
            }
        }

        ActivityLog::record('import_bank_deleted', null, ['name' => $bankDocument->doc_code . ' - ' . $bankDocument->bank_name]);
        $bankDocument->delete();

        return back()->with('success', __('تم حذف المستند البنكي'));
    }

    public function exportCsv()
    {
        $filename = 'nubar-import-bank-documents-' . now()->format('Y-m-d') . '.csv';

        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Doc Code', 'Type', 'Payment Method', 'Status', 'Bank', 'Branch', 'Reference No',
                'Shipment Code', 'Shipment Title', 'Supplier', 'Currency', 'Amount FX',
                'Exchange Rate', 'Amount Local', 'Bank Fees Local', 'Issue Date', 'Expiry Date', 'Settlement Date',
            ]);

            ImportBankDocument::with(['shipment', 'supplier'])
                ->orderByDesc('id')
                ->chunk(500, function ($rows) use ($out) {
                    foreach ($rows as $doc) {
                        fputcsv($out, [
                            $doc->doc_code,
                            __(ImportBankDocument::DOC_TYPES[$doc->doc_type] ?? $doc->doc_type),
                            $doc->payment_method,
                            __(ImportBankDocument::STATUSES[$doc->status] ?? $doc->status),
                            $doc->bank_name,
                            $doc->branch_name,
                            $doc->reference_no,
                            $doc->shipment?->shipment_code ?? '-',
                            $doc->shipment?->title ?? '-',
                            $doc->supplier?->display_name ?? '-',
                            $doc->currency,
                            $doc->amount_fx,
                            $doc->exchange_rate,
                            $doc->amount_local,
                            $doc->bank_fees_local,
                            $doc->issue_date?->format('Y-m-d'),
                            $doc->expiry_date?->format('Y-m-d'),
                            $doc->settlement_date?->format('Y-m-d'),
                        ]);
                    }
                });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function handleUpload(Request $request): array
    {
        if (!$request->hasFile('file')) {
            return [];
        }

        $file = $request->file('file');
        $ext = strtolower($file->getClientOriginalExtension());
        $allowed = Setting::allowedExtensions();
        if (in_array($ext, Setting::FORBIDDEN_EXTENSIONS, true) || (!empty($allowed) && !in_array($ext, $allowed, true))) {
            return ['error' => __('امتداد الملف غير مسموح به أمنياً.')];
        }

        $storedPath = Storage::disk('local')->putFile('imports/bank-documents', $file);

        return [
            'name' => $file->getClientOriginalName(),
            'path' => $storedPath,
            'mime' => $file->getClientMimeType(),
            'size' => (int) $file->getSize(),
        ];
    }

    private function createTreasuryLineForBankDoc(User $actor, ImportBankDocument $doc, int $sheetId): void
    {
        $doc->loadMissing(['shipment', 'supplier']);
        $totalLocal = round((float) $doc->amount_local + (float) $doc->bank_fees_local, 2);
        if ($totalLocal <= 0) {
            $totalLocal = round((float) $doc->bank_fees_local, 2);
        }

        $typeLabel = __(ImportBankDocument::DOC_TYPES[$doc->doc_type] ?? $doc->doc_type);
        $line = TreasuryLine::create([
            'sheet_id'             => $sheetId,
            'entry_date'           => $doc->settlement_date?->toDateString() ?? $doc->issue_date?->toDateString() ?? now()->toDateString(),
            'sector'               => __('الاستيراد والشحن'),
            'management'           => __('إدارة الاستيراد'),
            'department'           => __('الاعتمادات والبنوك'),
            'responsible_name'     => $doc->shipment?->assignee?->name ?? $actor->name,
            'executor_name'        => $actor->name,
            'receiver_name'        => $doc->bank_name . ($doc->supplier ? ' / ' . $doc->supplier->display_name : ''),
            'document_number'      => $doc->reference_no ?: $doc->doc_code,
            'incoming_amount'      => 0,
            'outgoing_amount'      => $totalLocal,
            'nubar_party_label'    => __('إدارة الاستيراد والشحن'),
            'client_party_label'   => $doc->supplier?->display_name ?? $doc->bank_name,
            'account_name_label'   => $typeLabel . ': ' . ($doc->shipment?->shipment_code ?? $doc->doc_code),
            'payment_method_label' => $doc->payment_method ?: 'LC',
            'notes'                => trim($typeLabel . ' - ' . $doc->bank_name . ($doc->reference_no ? ' #' . $doc->reference_no : '') . ($doc->notes ? ' | ' . $doc->notes : '')),
            'created_by'           => $actor->id,
        ]);

        $doc->update([
            'treasury_sheet_id' => $sheetId,
            'treasury_line_id'  => $line->id,
        ]);
    }

    private function validateDoc(Request $request): array
    {
        return $request->validate([
            'shipment_id'           => 'nullable|exists:import_shipments,id',
            'supplier_id'           => 'nullable|exists:import_suppliers,id',
            'doc_type'              => 'required|in:' . implode(',', array_keys(ImportBankDocument::DOC_TYPES)),
            'payment_method'        => 'nullable|in:' . implode(',', array_keys(ImportBankDocument::PAYMENT_METHODS)),
            'status'                => 'nullable|in:' . implode(',', array_keys(ImportBankDocument::STATUSES)),
            'bank_name'             => 'required|string|max:140',
            'branch_name'           => 'nullable|string|max:120',
            'reference_no'          => 'nullable|string|max:100',
            'currency'              => 'nullable|string|max:12',
            'amount_fx'             => 'nullable|numeric|min:0|max:999999999.99',
            'exchange_rate'         => 'nullable|numeric|min:0.0001|max:999999',
            'bank_fees_local'       => 'nullable|numeric|min:0|max:999999999.99',
            'issue_date'            => 'nullable|date',
            'expiry_date'           => 'nullable|date',
            'settlement_date'       => 'nullable|date',
            'notes'                 => 'nullable|string|max:4000',
            'file'                  => 'nullable|file|max:' . (Setting::maxUploadMb() * 1024),
            'sync_fees_to_shipment' => 'nullable|boolean',
            'post_to_treasury'      => 'nullable|boolean',
            'treasury_sheet_id'     => 'nullable|exists:treasury_sheets,id',
        ]);
    }
}
