<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryLine;
use App\Models\TreasurySheet;
use App\Services\TreasuryFieldValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Handles row-by-row creation, modification, and deletion of treasury ledger entries.
 */
class TreasuryLineController extends Controller
{
    public function store(Request $request, TreasuryFieldValidator $validator)
    {
        $data = $validator->validateLinePayload($request->all());
        $sheetId = $data['sheet_id'] ?? TreasurySheet::orderByDesc('id')->value('id');

        $line = DB::transaction(function () use ($request, $data, $sheetId) {
            $line = TreasuryLine::create([
                'sheet_id'             => $sheetId,
                'entry_date'           => $data['entry_date'],
                'sector'               => $data['sector'],
                'management'           => $data['management'],
                'department'           => $data['department'],
                'responsible_name'     => $data['responsible_name'],
                'executor_name'        => $data['executor_name'],
                'receiver_name'        => $data['receiver_name'],
                'document_number'      => $data['document_number'] ?? null,
                'incoming_amount'      => $data['incoming_amount'],
                'outgoing_amount'      => $data['outgoing_amount'],
                'nubar_party_id'       => $data['nubar_party_id'],
                'nubar_party_label'    => $data['nubar_party_label'],
                'client_party_id'      => $data['client_party_id'],
                'client_party_label'   => $data['client_party_label'],
                'account_name_id'      => $data['account_name_id'],
                'account_name_label'   => $data['account_name_label'],
                'payment_method_id'    => $data['payment_method_id'],
                'payment_method_label' => $data['payment_method_label'],
                'notes'                => $data['notes'] ?? null,
                'created_by'           => $request->user()->id,
            ]);

            $this->saveUploads($request, $line, 'treasury_docs', TreasuryAttachment::KIND_TREASURY_DOC);
            $this->saveUploads($request, $line, 'received_docs', TreasuryAttachment::KIND_RECEIVED_DOC);

            return $line;
        });

        ActivityLog::record('treasury_line_created', $line);
        return back()->with('success', __('تم إضافة سطر اليومية بنجاح'));
    }

    public function update(Request $request, TreasuryLine $line, TreasuryFieldValidator $validator)
    {
        $data = $validator->validateLinePayload($request->all());

        DB::transaction(function () use ($request, $line, $data) {
            $line->update([
                'entry_date'           => $data['entry_date'],
                'sector'               => $data['sector'],
                'management'           => $data['management'],
                'department'           => $data['department'],
                'responsible_name'     => $data['responsible_name'],
                'executor_name'        => $data['executor_name'],
                'receiver_name'        => $data['receiver_name'],
                'document_number'      => $data['document_number'] ?? null,
                'incoming_amount'      => $data['incoming_amount'],
                'outgoing_amount'      => $data['outgoing_amount'],
                'nubar_party_id'       => $data['nubar_party_id'],
                'nubar_party_label'    => $data['nubar_party_label'],
                'client_party_id'      => $data['client_party_id'],
                'client_party_label'   => $data['client_party_label'],
                'account_name_id'      => $data['account_name_id'],
                'account_name_label'   => $data['account_name_label'],
                'payment_method_id'    => $data['payment_method_id'],
                'payment_method_label' => $data['payment_method_label'],
                'notes'                => $data['notes'] ?? null,
                'updated_by'           => $request->user()->id,
            ]);

            $this->saveUploads($request, $line, 'treasury_docs', TreasuryAttachment::KIND_TREASURY_DOC);
            $this->saveUploads($request, $line, 'received_docs', TreasuryAttachment::KIND_RECEIVED_DOC);
        });

        ActivityLog::record('treasury_line_updated', $line);
        return back()->with('success', __('تم تحديث سطر اليومية'));
    }

    public function destroy(TreasuryLine $line)
    {
        ActivityLog::record('treasury_line_deleted', $line);
        $line->delete();

        return back()->with('success', __('تم حذف السطر'));
    }

    private function saveUploads(Request $request, TreasuryLine $line, string $inputKey, string $kind): void
    {
        if (!$request->hasFile($inputKey)) {
            return;
        }

        foreach ($request->file($inputKey) as $upload) {
            $ext = strtolower($upload->getClientOriginalExtension());
            $path = $upload->storeAs('treasury_docs', Str::uuid() . '.' . $ext, 'local');

            TreasuryAttachment::create([
                'treasury_line_id' => $line->id,
                'kind'             => $kind,
                'original_name'    => $upload->getClientOriginalName(),
                'path'             => $path,
                'mime_type'        => $upload->getMimeType(),
                'extension'        => $ext,
                'size'             => $upload->getSize(),
                'uploaded_by'      => $request->user()->id,
            ]);
        }
    }
}
