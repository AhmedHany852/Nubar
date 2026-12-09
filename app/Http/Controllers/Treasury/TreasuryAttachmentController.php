<?php

namespace App\Http\Controllers\Treasury;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\TreasuryAttachment;
use App\Models\TreasuryLine;
use App\Services\TreasuryFieldValidator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Manages Word, Excel, PDF, and image attachments for treasury ledger entries.
 */
class TreasuryAttachmentController extends Controller
{
    private const PREVIEW_TYPES = [
        'pdf'  => 'application/pdf',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
    ];

    private const RAW_TYPES = [
        'txt'  => 'text/plain; charset=utf-8',
        'csv'  => 'text/plain; charset=utf-8',
        'docx' => 'application/octet-stream',
        'xlsx' => 'application/octet-stream',
        'xls'  => 'application/octet-stream',
    ];

    public function store(Request $request, TreasuryLine $line, TreasuryFieldValidator $validator)
    {
        $request->validate([
            'kind'    => ['required', Rule::in([TreasuryAttachment::KIND_TREASURY_DOC, TreasuryAttachment::KIND_RECEIVED_DOC])],
            'files'   => 'required|array',
            'files.*' => $validator->attachmentRules(),
        ]);

        foreach ($request->file('files') as $upload) {
            $ext = strtolower($upload->getClientOriginalExtension());
            $path = $upload->storeAs('treasury_docs', Str::uuid() . '.' . $ext, 'local');

            $att = TreasuryAttachment::create([
                'treasury_line_id' => $line->id,
                'kind'             => $request->input('kind'),
                'original_name'    => $upload->getClientOriginalName(),
                'path'             => $path,
                'mime_type'        => $upload->getMimeType(),
                'extension'        => $ext,
                'size'             => $upload->getSize(),
                'uploaded_by'      => $request->user()->id,
            ]);

            ActivityLog::record('treasury_doc_uploaded', $line, ['file' => $att->original_name]);
        }

        return back()->with('success', __('تم رفع المستندات بنجاح'));
    }

    public function download(TreasuryAttachment $attachment)
    {
        return Storage::disk('local')->download($attachment->path, $attachment->original_name);
    }

    public function preview(TreasuryAttachment $attachment)
    {
        $ext = strtolower((string) $attachment->extension);
        abort_unless(isset(self::PREVIEW_TYPES[$ext]) && Storage::disk('local')->exists($attachment->path), 404);

        return response()->file(Storage::disk('local')->path($attachment->path), [
            'Content-Type'           => self::PREVIEW_TYPES[$ext],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function raw(TreasuryAttachment $attachment)
    {
        $ext = strtolower((string) $attachment->extension);
        abort_unless(isset(self::RAW_TYPES[$ext]) && Storage::disk('local')->exists($attachment->path), 404);

        return response()->file(Storage::disk('local')->path($attachment->path), [
            'Content-Type'           => self::RAW_TYPES[$ext],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function destroy(TreasuryAttachment $attachment)
    {
        Storage::disk('local')->delete($attachment->path);
        ActivityLog::record('treasury_doc_deleted', $attachment->line, ['file' => $attachment->original_name]);
        $attachment->delete();

        return back()->with('success', __('تم حذف المستند'));
    }
}
