<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\StoredFile;
use App\Services\AccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class FolderController extends Controller
{
    public function show(AccessService $access, ?Folder $folder = null)
    {
        $user = auth()->user();

        if ($folder) {
            Gate::authorize('view', $folder);

            $folders = Folder::with('icon')->where('parent_id', $folder->id)->orderBy('name')->get();
            $files   = StoredFile::with('icon')->where('folder_id', $folder->id)->orderBy('name')->get();
            $canEdit = Gate::allows('update', $folder);

            // نعرض في الـ breadcrumb بس الفولدرات المسموح بيها
            $levels = $access->folderLevels($user);
            $breadcrumbs = array_values(array_filter(
                $folder->breadcrumbs(),
                fn ($c) => $user->isAdmin() || isset($levels[$c->id])
            ));
        } elseif ($user->isAdmin()) {
            $folders = Folder::with('icon')->whereNull('parent_id')->orderBy('name')->get();
            $files   = StoredFile::with('icon')->whereNull('folder_id')->orderBy('name')->get();
            $canEdit = true;
            $breadcrumbs = [];
        } else {
            // "المشاركة معي"
            $folders = $access->topLevelFolders($user)->with('icon')->orderBy('name')->get();
            $files   = $access->sharedRootFiles($user)->with('icon')->orderBy('name')->get();
            $canEdit = false;
            $breadcrumbs = [];
        }

        // وجهات النقل (للمودال)
        $moveTargets = ($folders->isNotEmpty() || $files->isNotEmpty())
            ? $access->editableFolderPaths($user)
            : [];

        return view('folders.show', compact('folder', 'folders', 'files', 'breadcrumbs', 'canEdit', 'moveTargets'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'parent_id' => 'nullable|exists:folders,id',
            'icon_id'   => 'nullable|exists:icons,id',
        ]);

        if (!empty($data['parent_id'])) {
            Gate::authorize('update', Folder::findOrFail($data['parent_id']));
        } else {
            abort_unless($request->user()->isAdmin(), 403, 'الادمن بس يعمل فولدر رئيسي');
        }

        $folder = Folder::create($data + ['created_by' => auth()->id()]);
        ActivityLog::record('folder_created', $folder);

        return back()->with('success', 'تم إنشاء الفولدر');
    }

    public function rename(Request $request, Folder $folder)
    {
        Gate::authorize('update', $folder);
        $data = $request->validate(['new_name' => 'required|string|max:255']);

        $old = $folder->name;
        $folder->update(['name' => $data['new_name']]);
        ActivityLog::record('folder_renamed', $folder, ['from' => $old]);

        return back()->with('success', 'تم تغيير الاسم');
    }

    public function move(Request $request, Folder $folder)
    {
        Gate::authorize('update', $folder);
        $data = $request->validate(['folder_id' => 'nullable|exists:folders,id']);

        if (!empty($data['folder_id'])) {
            $target = Folder::findOrFail($data['folder_id']);
            Gate::authorize('update', $target);

            // ممنوع تنقل فولدر جوه نفسه أو جوه أحد أبنائه
            for ($p = $target, $i = 0; $p && $i < 100; $p = $p->parent, $i++) {
                abort_if($p->id === $folder->id, 422, 'مينفعش تنقل الفولدر جوه نفسه');
            }
        } else {
            abort_unless($request->user()->isAdmin(), 403, 'الادمن بس ينقل للرئيسية');
        }

        $folder->update(['parent_id' => $data['folder_id'] ?? null]);
        ActivityLog::record('folder_moved', $folder);

        return back()->with('success', 'تم النقل');
    }

    public function updateIcon(Request $request, Folder $folder)
    {
        Gate::authorize('update', $folder);
        $data = $request->validate(['icon_id' => 'nullable|exists:icons,id']);

        $folder->update($data);
        ActivityLog::record('icon_changed', $folder, $data);

        return back();
    }

    public function destroy(Folder $folder)
    {
        Gate::authorize('delete', $folder);

        $parentId = $folder->parent_id;
        $this->trash($folder);
        ActivityLog::record('folder_deleted', $folder);

        return redirect()->route('folders.show', $parentId)->with('success', 'تم نقل الفولدر لسلة المحذوفات');
    }

    // soft delete للفولدر وكل اللي جواه
    private function trash(Folder $folder): void
    {
        $folder->children->each(fn ($child) => $this->trash($child));
        $folder->files->each->delete();
        $folder->delete();
    }
}
