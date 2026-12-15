<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Folder;
use App\Services\AccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class FolderController extends Controller
{
    public function show(Request $request, AccessService $access, ?Folder $folder = null)
    {
        return $this->renderDirectory($request, $access, Folder::MODULE_ARCHIVE, $folder);
    }

    public function treasuryArchive(Request $request, AccessService $access, ?Folder $folder = null)
    {
        abort_unless($request->user()->canAccessTreasury(), 403);

        return $this->renderDirectory($request, $access, Folder::MODULE_TREASURY, $folder);
    }

    private function renderDirectory(Request $request, AccessService $access, string $module, ?Folder $folder = null)
    {
        $user = $request->user();

        if ($folder) {
            Gate::authorize('view', $folder);
            $folders = $folder->children()->with('icon')->orderBy('name')->get();
            $files = $folder->files()->with('icon')->orderBy('name')->get();
            $canEdit = $user->can('update', $folder);
        } elseif ($module === Folder::MODULE_TREASURY) {
            if (Folder::hasModuleColumn()) {
                $folders = Folder::where('module', Folder::MODULE_TREASURY)
                    ->where(function ($q) {
                        $q->whereNull('parent_id')
                            ->orWhereNotIn('parent_id', Folder::where('module', Folder::MODULE_TREASURY)->select('id'));
                    })
                    ->with('icon')
                    ->orderBy('name')
                    ->get();
                $files = \App\Models\StoredFile::where('module', \App\Models\StoredFile::MODULE_TREASURY)
                    ->where(function ($q) {
                        $q->whereNull('folder_id')
                            ->orWhereNotIn('folder_id', Folder::where('module', Folder::MODULE_TREASURY)->select('id'));
                    })
                    ->with('icon')
                    ->orderBy('name')
                    ->get();
            } else {
                $folders = collect();
                $files = collect();
            }
            $canEdit = $user->canAccessTreasury();
        } elseif ($user->isAdmin() || $user->hasPermission('files.root_manage')) {
            $folders = Folder::whereNull('parent_id')->with('icon')->orderBy('name')->get();
            $files = \App\Models\StoredFile::whereNull('folder_id')->with('icon')->orderBy('name')->get();
            $canEdit = true;
        } else {
            $folders = $access->topLevelFolders($user)->with('icon')->orderBy('name')->get();
            $files = $access->sharedRootFiles($user)->with('icon')->orderBy('name')->get();
            $canEdit = false;
        }

        return view('folders.show', [
            'folder'      => $folder,
            'module'      => $module,
            'breadcrumbs' => $folder ? $folder->breadcrumbs() : [],
            'folders'     => $folders,
            'files'       => $files,
            'canEdit'     => $canEdit,
            'moveTargets' => $access->editableFolderPaths($user),
        ]);
    }

    public function store(Request $request)
    {
        $validModules = array_keys(Folder::registeredModules());
        $data = $request->validate([
            'name'      => 'required|string|max:255',
            'name_en'   => 'nullable|string|max:255',
            'parent_id' => 'nullable|exists:folders,id',
            'module'    => ['nullable', 'string', 'max:50', Rule::in($validModules)],
        ]);

        $user = $request->user();
        $requestedModule = $data['module'] ?? null;

        if (!empty($data['parent_id'])) {
            $parent = Folder::findOrFail($data['parent_id']);
            Gate::authorize('update', $parent);
            $module = $requestedModule ?: ($parent->module ?: Folder::MODULE_ARCHIVE);
        } else {
            $module = $requestedModule ?: Folder::MODULE_ARCHIVE;
            if ($module !== Folder::MODULE_ARCHIVE) {
                abort_unless($user->canAccessModule($module), 403);
            } else {
                abort_unless($user->isAdmin() || $user->hasPermission('files.root_manage'), 403, __('الادمن بس ينشئ فولدرات رئيسية'));
            }
        }

        if ($module !== Folder::MODULE_ARCHIVE && !$user->canAccessModule($module)) {
            $module = Folder::MODULE_ARCHIVE;
        }

        $payload = [
            'name'       => trim($data['name']),
            'name_en'    => filled($data['name_en'] ?? null) ? trim($data['name_en']) : null,
            'parent_id'  => $data['parent_id'] ?? null,
            'created_by' => auth()->id(),
        ];
        if (Folder::hasModuleColumn()) {
            $payload['module'] = $module;
        }

        $folder = Folder::create($payload);

        ActivityLog::record('folder_created', $folder);
        return back()->with('success', __('تم إنشاء الفولدر'));
    }

    public function quickStore(Request $request)
    {
        $validModules = array_keys(Folder::registeredModules());
        $data = $request->validate([
            'name'   => 'required|string|max:255',
            'module' => ['nullable', 'string', 'max:50', Rule::in($validModules)],
        ]);

        $user = $request->user();
        $name = trim($data['name']);
        $module = $data['module'] ?? Folder::MODULE_ARCHIVE;
        if ($module !== Folder::MODULE_ARCHIVE && !$user->canAccessModule($module)) {
            $module = Folder::MODULE_ARCHIVE;
        }

        $folder = Folder::whereNull('parent_id')
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name, 'UTF-8')])
            ->first();

        if (!$folder) {
            $payload = [
                'name'       => $name,
                'parent_id'  => null,
                'created_by' => $user->id,
            ];
            if (Folder::hasModuleColumn()) {
                $payload['module'] = $module;
            }
            $folder = Folder::create($payload);
            ActivityLog::record('folder_created', $folder);
        }

        return response()->json([
            'id'    => $folder->id,
            'label' => $folder->display_name,
        ]);
    }

    public function rename(Request $request, Folder $folder)
    {
        Gate::authorize('update', $folder);
        $data = $request->validate([
            'new_name'    => 'required|string|max:255',
            'new_name_en' => 'nullable|string|max:255',
        ]);
        $old = $folder->name;
        $folder->update([
            'name'    => trim($data['new_name']),
            'name_en' => filled($data['new_name_en'] ?? null) ? trim($data['new_name_en']) : null,
        ]);
        ActivityLog::record('folder_renamed', $folder, ['from' => $old]);

        return back()->with('success', __('تم تغيير الاسم'));
    }

    public function move(Request $request, Folder $folder)
    {
        Gate::authorize('update', $folder);
        $validModules = array_keys(Folder::registeredModules());
        $data = $request->validate([
            'folder_id'         => 'nullable|exists:folders,id',
            'module'            => ['nullable', 'string', 'max:50', Rule::in(array_merge(['keep'], $validModules))],
            'apply_to_children' => 'nullable|boolean',
        ]);

        $user = $request->user();
        $targetId = $data['folder_id'] ?? null;
        $moduleChoice = $data['module'] ?? 'keep';
        $currentModule = $folder->module ?: Folder::MODULE_ARCHIVE;
        $isChangingModule = in_array($moduleChoice, $validModules, true);
        $newModule = $isChangingModule ? $moduleChoice : $currentModule;

        if ($newModule !== Folder::MODULE_ARCHIVE) {
            abort_unless($user->canAccessModule($newModule), 403);
        }

        if ($targetId) {
            $target = Folder::findOrFail($targetId);
            Gate::authorize('update', $target);
            abort_if($target->id === $folder->id || in_array($target->id, $folder->descendantIds(), true), 422, __('مينفعش تنقل الفولدر جوه نفسه.'));
        } else {
            if ($newModule !== Folder::MODULE_ARCHIVE) {
                abort_unless($user->isAdmin() || $user->canAccessModule($newModule), 403);
            } else {
                abort_unless($user->isAdmin() || $user->hasPermission('files.root_manage'), 403, __('الادمن بس ينقل للرئيسية'));
            }
        }

        $updates = ['parent_id' => $targetId];
        if (Folder::hasModuleColumn() && $isChangingModule) {
            $updates['module'] = $newModule;
        }
        $folder->update($updates);

        if (
            Folder::hasModuleColumn()
            && $isChangingModule
            && $request->boolean('apply_to_children')
        ) {
            $descendantIds = $folder->descendantIds();
            if ($descendantIds) {
                Folder::whereIn('id', $descendantIds)->update(['module' => $newModule]);
            }
            if (\App\Models\StoredFile::hasModuleColumn()) {
                \App\Models\StoredFile::whereIn('folder_id', array_merge([$folder->id], $descendantIds))
                    ->update(['module' => $newModule]);
            }
        }

        ActivityLog::record('folder_moved', $folder, ['module' => $newModule]);

        return back()->with('success', __('تم نقل الفولدر'));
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
        $this->softDeleteTree($folder);
        ActivityLog::record('folder_deleted', $folder);

        return back()->with('success', __('تم نقل الفولدر ومحتواه لسلة المحذوفات'));
    }

    private function softDeleteTree(Folder $folder): void
    {
        foreach ($folder->children as $child) {
            $this->softDeleteTree($child);
        }
        $folder->files()->delete();
        $folder->delete();
    }
}
