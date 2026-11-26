<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractFileText;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\Setting;
use App\Models\StoredFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileController extends Controller
{
    private const PREVIEW_TYPES = [
        'pdf' => 'application/pdf',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
    ];

    /** أنواع بنسلّمها للعارض (JS) كبيانات خام، مش بتتفتح مباشرة في المتصفح */
    private const RAW_TYPES = [
        'txt'  => 'text/plain; charset=utf-8',
        'csv'  => 'text/plain; charset=utf-8',
        'docx' => 'application/octet-stream',
        'xlsx' => 'application/octet-stream',
    ];

    public function store(Request $request)
    {
        $maxKb = Setting::maxUploadMb() * 1024;
        $exts  = Setting::allowedExtensions();

        $request->validate([
            'folder_id' => 'nullable|exists:folders,id',
            'files'     => 'required|array',
            'files.*'   => ['file', "max:{$maxKb}", 'extensions:' . implode(',', $exts)],
        ], [
            'files.*.max'        => "حجم الملف أكبر من الحد المسموح ({$maxKb} KB).",
            'files.*.extensions' => 'نوع الملف مش مسموح. المسموح: ' . implode(', ', $exts),
        ]);

        if ($request->filled('folder_id')) {
            Gate::authorize('update', Folder::findOrFail($request->folder_id));
        } else {
            abort_unless($request->user()->isAdmin(), 403, 'الادمن بس يرفع في الرئيسية');
        }

        foreach ($request->file('files') as $upload) {
            $ext  = strtolower($upload->getClientOriginalExtension());
            $path = $upload->storeAs('documents', Str::uuid() . '.' . $ext, 'local'); // خارج public

            $file = StoredFile::create([
                'folder_id'   => $request->folder_id,
                'name'        => $upload->getClientOriginalName(),
                'path'        => $path,
                'mime_type'   => $upload->getMimeType(),
                'extension'   => $ext,
                'size'        => $upload->getSize(),
                'uploaded_by' => auth()->id(),
            ]);

            ActivityLog::record('uploaded', $file);

            if (in_array($ext, ExtractFileText::SUPPORTED, true)) {
                ExtractFileText::dispatchAfterResponse($file);   // فهرسة المحتوى للبحث
            }
        }

        return back()->with('success', 'تم رفع الملفات');
    }

    public function download(StoredFile $file)
    {
        Gate::authorize('view', $file);
        ActivityLog::record('downloaded', $file);

        return Storage::disk('local')->download($file->path, $file->name);
    }

    /** معاينة PDF والصور داخل المتصفح */
    public function preview(StoredFile $file)
    {
        Gate::authorize('view', $file);
        abort_unless(isset(self::PREVIEW_TYPES[$file->extension]), 404);
        ActivityLog::record('viewed', $file);

        return Storage::disk('local')->response($file->path, $file->name, [
            'Content-Type'           => self::PREVIEW_TYPES[$file->extension],   // مش بنثق في محتوى الملف
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** محتوى الملف للعارض (docx / xlsx / txt / csv) */
    public function raw(StoredFile $file)
    {
        Gate::authorize('view', $file);
        abort_unless(isset(self::RAW_TYPES[$file->extension]), 404);
        ActivityLog::record('viewed', $file);

        return Storage::disk('local')->response($file->path, $file->name, [
            'Content-Type'           => self::RAW_TYPES[$file->extension],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function rename(Request $request, StoredFile $file)
    {
        Gate::authorize('update', $file);
        $data = $request->validate(['new_name' => 'required|string|max:255']);

        $old = $file->name;
        $file->update(['name' => $data['new_name']]);
        ActivityLog::record('file_renamed', $file, ['from' => $old]);

        return back()->with('success', 'تم تغيير الاسم');
    }

    public function move(Request $request, StoredFile $file)
    {
        Gate::authorize('update', $file);
        $data = $request->validate(['folder_id' => 'nullable|exists:folders,id']);

        if (!empty($data['folder_id'])) {
            Gate::authorize('update', Folder::findOrFail($data['folder_id']));
        } else {
            abort_unless($request->user()->isAdmin(), 403, 'الادمن بس ينقل للرئيسية');
        }

        $file->update(['folder_id' => $data['folder_id'] ?? null]);
        ActivityLog::record('file_moved', $file);

        return back()->with('success', 'تم النقل');
    }

    public function updateIcon(Request $request, StoredFile $file)
    {
        Gate::authorize('update', $file);
        $data = $request->validate(['icon_id' => 'nullable|exists:icons,id']);

        $file->update($data);
        ActivityLog::record('icon_changed', $file, $data);

        return back();
    }

    public function destroy(StoredFile $file)
    {
        Gate::authorize('delete', $file);

        $file->delete(); // soft delete → سلة المحذوفات
        ActivityLog::record('deleted', $file);

        return back()->with('success', 'تم نقل الملف لسلة المحذوفات');
    }
}
