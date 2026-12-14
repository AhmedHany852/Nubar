<?php

namespace App\Http\Controllers;

use App\Jobs\ExtractFileText;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\Setting;
use App\Models\StoredFile;
use App\Services\SearchIndexer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Manages file uploads, inline previews, downloads, renaming, moving, and soft deletion.
 */
class FileController extends Controller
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

    public function store(Request $request, SearchIndexer $indexer)
    {
        $maxKb = Setting::maxUploadMb() * 1024;
        $exts = Setting::allowedExtensions();

        $validModules = array_keys(Folder::registeredModules());
        $request->validate([
            'folder_id' => 'nullable|exists:folders,id',
            'module'    => ['nullable', 'string', 'max:50', Rule::in($validModules)],
            'name_ar'   => 'nullable|string|max:255',
            'name_en'   => 'nullable|string|max:255',
            'files'     => 'required|array',
            'files.*'   => ['file', "max:{$maxKb}", 'extensions:' . implode(',', $exts)],
        ], [
            'files.*.max'        => __('حجم الملف أكبر من الحد المسموح (:max KB).', ['max' => $maxKb]),
            'files.*.extensions' => __('نوع الملف مش مسموح. المسموح: :types', ['types' => implode(', ', $exts)]),
        ]);

        $user = $request->user();
        $requestedModule = $request->input('module');

        $folderId = $request->folder_id;
        if ($request->filled('folder_id')) {
            $parent = Folder::findOrFail($request->folder_id);
            Gate::authorize('update', $parent);
            $module = $requestedModule ?: ($parent->module ?: StoredFile::MODULE_ARCHIVE);
        } else {
            $module = $requestedModule ?: StoredFile::MODULE_ARCHIVE;
            if ($module !== StoredFile::MODULE_ARCHIVE) {
                abort_unless($user->canAccessModule($module), 403);
            } else {
                abort_unless($user->isAdmin() || $user->hasPermission('files.root_manage'), 403, __('الادمن بس يرفع في الرئيسية'));
            }
        }

        if ($module !== StoredFile::MODULE_ARCHIVE && !$user->canAccessModule($module)) {
            $module = StoredFile::MODULE_ARCHIVE;
        }

        $uploadedFiles = $request->file('files');
        $singleUpload = count($uploadedFiles) === 1;
        $customAr = $singleUpload && $request->filled('name_ar') ? trim((string) $request->input('name_ar')) : null;
        $customEn = $singleUpload && $request->filled('name_en') ? trim((string) $request->input('name_en')) : null;

        foreach ($uploadedFiles as $upload) {
            $ext = strtolower($upload->getClientOriginalExtension());
            $path = $upload->storeAs('documents', Str::uuid() . '.' . $ext, 'local');
            $originalName = $upload->getClientOriginalName();

            $payload = [
                'folder_id'   => $folderId,
                'name'        => $customAr ? $this->ensureExtension($customAr, $ext) : $originalName,
                'name_en'     => $customEn ? $this->ensureExtension($customEn, $ext) : null,
                'path'        => $path,
                'mime_type'   => $upload->getMimeType(),
                'extension'   => $ext,
                'size'        => $upload->getSize(),
                'uploaded_by' => auth()->id(),
            ];
            if (StoredFile::hasModuleColumn()) {
                $payload['module'] = $module;
            }

            $file = StoredFile::create($payload);

            $indexer->indexFile($file, false);
            ActivityLog::record('uploaded', $file);

            if (in_array($ext, ExtractFileText::SUPPORTED, true)) {
                ExtractFileText::dispatchAfterResponse($file);
            }
        }

        return back()->with('success', __('تم رفع الملفات'));
    }

    public function download(StoredFile $file)
    {
        Gate::authorize('view', $file);
        ActivityLog::record('downloaded', $file);

        $fullPath = $this->resolveFilePath($file->path);
        abort_unless($fullPath !== null, 404);

        $downloadName = $this->ensureExtension($file->display_name, (string) $file->extension);

        return response()->download($fullPath, $downloadName);
    }

    public function preview(StoredFile $file)
    {
        Gate::authorize('view', $file);
        $ext = strtolower((string) $file->extension);
        abort_unless(isset(self::PREVIEW_TYPES[$ext]), 404);

        $fullPath = $this->resolveFilePath($file->path);
        abort_unless($fullPath !== null, 404);

        ActivityLog::record('viewed', $file);

        return response()->file($fullPath, [
            'Content-Type'           => self::PREVIEW_TYPES[$ext],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function raw(StoredFile $file)
    {
        Gate::authorize('view', $file);
        $ext = strtolower((string) $file->extension);
        abort_unless(isset(self::RAW_TYPES[$ext]), 404);

        $fullPath = $this->resolveFilePath($file->path);
        abort_unless($fullPath !== null, 404);

        ActivityLog::record('viewed', $file);

        return response()->file($fullPath, [
            'Content-Type'           => self::RAW_TYPES[$ext],
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function resolveFilePath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace('\\', '/', $relativePath), '/');
        if (Storage::disk('local')->exists($clean)) {
            return Storage::disk('local')->path($clean);
        }
        if (Storage::disk('public')->exists($clean)) {
            return Storage::disk('public')->path($clean);
        }
        $legacy = storage_path('app/' . $clean);
        return is_file($legacy) ? $legacy : null;
    }

    public function rename(Request $request, StoredFile $file, SearchIndexer $indexer)
    {
        Gate::authorize('update', $file);
        $data = $request->validate([
            'new_name'    => 'required|string|max:255',
            'new_name_en' => 'nullable|string|max:255',
        ]);
        $old = $file->name;
        $ext = (string) $file->extension;
        $file->update([
            'name'    => $this->ensureExtension(trim($data['new_name']), $ext),
            'name_en' => filled($data['new_name_en'] ?? null) ? $this->ensureExtension(trim($data['new_name_en']), $ext) : null,
        ]);
        $indexer->indexFile($file, false);

        ActivityLog::record('file_renamed', $file, ['from' => $old]);
        return back()->with('success', __('تم تغيير الاسم'));
    }

    private function ensureExtension(string $name, string $ext): string
    {
        $cleanExt = ltrim(strtolower($ext), '.');
        if ($cleanExt === '') {
            return $name;
        }
        if (str_ends_with(strtolower($name), '.' . $cleanExt)) {
            return $name;
        }

        return $name . '.' . $cleanExt;
    }

    public function move(Request $request, StoredFile $file)
    {
        Gate::authorize('update', $file);
        $validModules = array_keys(Folder::registeredModules());
        $data = $request->validate([
            'folder_id' => 'nullable|exists:folders,id',
            'module'    => ['nullable', 'string', 'max:50', Rule::in(array_merge(['keep'], $validModules))],
        ]);

        $user = $request->user();
        $moduleChoice = $data['module'] ?? 'keep';
        $currentModule = $file->module ?: StoredFile::MODULE_ARCHIVE;
        $isChangingModule = in_array($moduleChoice, $validModules, true);
        $newModule = $isChangingModule ? $moduleChoice : $currentModule;

        if ($newModule !== StoredFile::MODULE_ARCHIVE) {
            abort_unless($user->canAccessModule($newModule), 403);
        }

        $targetFolderId = $data['folder_id'] ?? null;

        if (!empty($targetFolderId)) {
            $target = Folder::findOrFail($targetFolderId);
            Gate::authorize('update', $target);
        } else {
            if ($newModule !== StoredFile::MODULE_ARCHIVE) {
                abort_unless($user->isAdmin() || $user->canAccessModule($newModule), 403);
            } else {
                abort_unless($user->isAdmin() || $user->hasPermission('files.root_manage'), 403, __('الادمن بس ينقل للرئيسية'));
            }
        }

        $updates = ['folder_id' => $targetFolderId];
        if (StoredFile::hasModuleColumn() && $isChangingModule) {
            $updates['module'] = $newModule;
        }

        $file->update($updates);
        ActivityLog::record('file_moved', $file, ['module' => $newModule]);

        return back()->with('success', __('تم النقل'));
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
        $file->delete();
        ActivityLog::record('deleted', $file);

        return back()->with('success', __('تم نقل الملف لسلة المحذوفات'));
    }
}
