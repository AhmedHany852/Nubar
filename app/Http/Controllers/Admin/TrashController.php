<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\Permission;
use App\Models\StoredFile;
use Illuminate\Support\Facades\Storage;

class TrashController extends Controller
{
    public function index()
    {
        return view('admin.trash.index', [
            'folders' => Folder::onlyTrashed()->with('creator')->latest('deleted_at')->get(),
            'files'   => StoredFile::onlyTrashed()->with('uploader')->latest('deleted_at')->get(),
        ]);
    }

    public function restore(string $type, int $id)
    {
        if ($type === 'file') {
            $file = StoredFile::onlyTrashed()->findOrFail($id);
            // لو فولدره لسه في السلة نرجّعه للرئيسية
            if ($file->folder_id && Folder::onlyTrashed()->whereKey($file->folder_id)->exists()) {
                $file->folder_id = null;
            }
            $file->restore();
            ActivityLog::record('restored', $file);
        } else {
            $folder = Folder::onlyTrashed()->findOrFail($id);
            $this->restoreFolder($folder);
            ActivityLog::record('restored', $folder);
        }

        return back()->with('success', 'تم الاسترجاع');
    }

    public function destroy(string $type, int $id)
    {
        if ($type === 'file') {
            $file = StoredFile::onlyTrashed()->findOrFail($id);
            ActivityLog::record('purged', $file);
            $this->purgeFile($file);
        } else {
            $folder = Folder::onlyTrashed()->findOrFail($id);
            ActivityLog::record('purged', $folder);
            $this->purgeFolder($folder);
        }

        return back()->with('success', 'تم الحذف نهائياً');
    }

    public function empty()
    {
        foreach (Folder::onlyTrashed()->get() as $folder) {
            if (Folder::withTrashed()->whereKey($folder->id)->exists()) {
                $this->purgeFolder($folder);
            }
        }
        StoredFile::onlyTrashed()->get()->each(fn ($f) => $this->purgeFile($f));

        ActivityLog::record('trash_emptied');

        return back()->with('success', 'تم إفراغ السلة');
    }

    // ------------------------------------------------------------

    /** بنرجّع الفولدر وكل اللي اتحذف معاه في نفس اللحظة تقريباً */
    private function restoreFolder(Folder $folder): void
    {
        $from = $folder->deleted_at->copy()->subSeconds(10);
        $to   = $folder->deleted_at->copy()->addSeconds(2);

        if ($folder->parent_id && Folder::onlyTrashed()->whereKey($folder->parent_id)->exists()) {
            $folder->parent_id = null;
        }
        $folder->restore();

        $this->restoreInside($folder, $from, $to);
    }

    private function restoreInside(Folder $folder, $from, $to): void
    {
        StoredFile::onlyTrashed()->where('folder_id', $folder->id)
            ->whereBetween('deleted_at', [$from, $to])->get()->each->restore();

        Folder::onlyTrashed()->where('parent_id', $folder->id)
            ->whereBetween('deleted_at', [$from, $to])->get()
            ->each(function (Folder $child) use ($from, $to) {
                $child->restore();
                $this->restoreInside($child, $from, $to);
            });
    }

    private function purgeFile(StoredFile $file): void
    {
        Storage::disk('local')->delete($file->path);
        Permission::where('permissible_type', 'file')->where('permissible_id', $file->id)->delete();
        $file->forceDelete();
    }

    private function purgeFolder(Folder $folder): void
    {
        foreach (Folder::withTrashed()->where('parent_id', $folder->id)->get() as $child) {
            $this->purgeFolder($child);
        }
        foreach (StoredFile::withTrashed()->where('folder_id', $folder->id)->get() as $file) {
            $this->purgeFile($file);
        }
        Permission::where('permissible_type', 'folder')->where('permissible_id', $folder->id)->delete();
        $folder->forceDelete();
    }
}
