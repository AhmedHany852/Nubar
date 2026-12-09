<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\Permission;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Access rules:
 *  1) Admins and super admins have full access to all folders and files.
 *  2) Folder creators / file uploaders have full edit access on items they created.
 *  3) Folder permissions are inherited by all nested descendants.
 *  4) Permissions are granted to users or groups at two levels: view < edit.
 *  5) Otherwise access is denied.
 */
class AccessService
{
    public const NONE = 0;
    public const VIEW = 1;
    public const EDIT = 2;

    private const RANK = ['view' => self::VIEW, 'edit' => self::EDIT];

    private array $folderCache = [];
    private array $fileCache = [];
    private array $groupCache = [];

    /** [folder_id => level] for all folders accessible to the user (including inherited). */
    public function folderLevels(User $user): array
    {
        return $this->folderCache[$user->id] ??= $this->buildFolderLevels($user);
    }

    /** [file_id => level] for direct file-level permissions. */
    public function fileGrants(User $user): array
    {
        return $this->fileCache[$user->id] ??= $this->grantsFor($user, 'file')
            ->mapWithKeys(fn ($g) => [$g->permissible_id => self::RANK[$g->level] ?? self::VIEW])
            ->all();
    }

    public function folderLevel(User $user, Folder $folder): int
    {
        if ($user->isAdmin()) {
            return self::EDIT;
        }
        return $this->folderLevels($user)[$folder->id] ?? self::NONE;
    }

    public function fileLevel(User $user, StoredFile $file): int
    {
        $fileMod = $file->module ?: StoredFile::MODULE_ARCHIVE;
        if (
            $user->isAdmin()
            || $file->uploaded_by === $user->id
            || ($fileMod !== StoredFile::MODULE_ARCHIVE && $user->canAccessModule($fileMod))
        ) {
            return self::EDIT;
        }
        return max(
            $this->folderLevels($user)[$file->folder_id] ?? self::NONE,
            $this->fileGrants($user)[$file->id] ?? self::NONE
        );
    }

    /** Top-level shared folders whose parent is null or inaccessible (or outside the given module). */
    public function topLevelFolders(User $user, ?string $module = null): Builder
    {
        $ids = array_keys($this->folderLevels($user));

        $query = Folder::whereIn('id', $ids);

        if ($module && Folder::hasModuleColumn()) {
            $sameModuleIds = Folder::where('module', $module)->whereIn('id', $ids)->pluck('id')->all();

            return $query->where('module', $module)->where(function ($q) use ($sameModuleIds) {
                $q->whereNull('parent_id')->orWhereNotIn('parent_id', $sameModuleIds);
            });
        }

        return $query->where(function ($q) use ($ids) {
            $q->whereNull('parent_id')->orWhereNotIn('parent_id', $ids);
        });
    }

    /** Files directly accessible while their parent folder is not (or outside the given module). */
    public function sharedRootFiles(User $user, ?string $module = null): Builder
    {
        $ids = array_keys($this->folderLevels($user));
        $query = StoredFile::visibleTo($user);

        if ($module && StoredFile::hasModuleColumn()) {
            $sameModuleIds = Folder::where('module', $module)->whereIn('id', $ids)->pluck('id')->all();

            return $query->where('module', $module)->where(function ($q) use ($sameModuleIds) {
                $q->whereNull('folder_id')->orWhereNotIn('folder_id', $sameModuleIds);
            });
        }

        return $query->where(function ($q) use ($ids) {
            $q->whereNull('folder_id')->orWhereNotIn('folder_id', $ids);
        });
    }

    /** Editable folder breadcrumb paths keyed by folder ID across the unified tree. */
    public function editableFolderPaths(User $user, ?string $module = null): array
    {
        $cols = ['id', 'parent_id', 'name', 'name_en'];
        if (Folder::hasModuleColumn()) {
            $cols[] = 'module';
        }

        $all = Folder::when($module, fn ($q) => $q->inModule($module))
            ->get($cols)
            ->keyBy('id');
        $levels = $this->folderLevels($user);
        $out    = [];

        foreach ($all as $folder) {
            if (!$user->isAdmin() && ($levels[$folder->id] ?? 0) < self::EDIT) {
                continue;
            }
            $parts = [];
            $cur   = $folder;
            $guard = 0;
            while ($cur && $guard++ < 100) {
                if (!$user->isAdmin() && !isset($levels[$cur->id])) {
                    break;
                }
                array_unshift($parts, $cur->display_name);
                $cur = $all->get($cur->parent_id);
            }
            $modKey = $folder->module ?? Folder::MODULE_ARCHIVE;
            $prefix = $modKey !== Folder::MODULE_ARCHIVE
                ? '[' . Folder::moduleLabel($modKey) . '] '
                : '';
            $out[$folder->id] = $prefix . implode(' › ', $parts);
        }

        asort($out);

        return $out;
    }

    // ---------------------------------------------------------------

    private function buildFolderLevels(User $user): array
    {
        $levels = [];

        foreach ($this->grantsFor($user, 'folder') as $g) {
            $rank = self::RANK[$g->level] ?? self::VIEW;
            $levels[$g->permissible_id] = max($levels[$g->permissible_id] ?? 0, $rank);
        }
        foreach (Folder::where('created_by', $user->id)->pluck('id') as $id) {
            $levels[$id] = self::EDIT;
        }
        if (Folder::hasModuleColumn()) {
            $moduleKeys = $user->accessibleNonArchiveModules();
            if (!empty($moduleKeys)) {
                foreach (Folder::whereIn('module', $moduleKeys)->pluck('id') as $id) {
                    $levels[$id] = self::EDIT;
                }
            }
        }

        if (!$levels) {
            return [];
        }

        // Inherit permissions across all descendant folders
        $children = Folder::get(['id', 'parent_id'])->groupBy('parent_id');
        $stack = array_keys($levels);

        while ($stack) {
            $id  = array_pop($stack);
            $lvl = $levels[$id];
            foreach ($children->get($id, []) as $child) {
                if (($levels[$child->id] ?? 0) < $lvl) {
                    $levels[$child->id] = $lvl;
                    $stack[] = $child->id;
                }
            }
        }

        return $levels;
    }

    private function grantsFor(User $user, string $type)
    {
        $groupIds = $this->groupCache[$user->id] ??= $user->groups()->pluck('groups.id')->all();

        return Permission::where('permissible_type', $type)
            ->where(function ($q) use ($user, $groupIds) {
                $q->where(fn ($w) => $w->where('grantee_type', 'user')->where('grantee_id', $user->id))
                  ->orWhere(fn ($w) => $w->where('grantee_type', 'group')->whereIn('grantee_id', $groupIds));
            })
            ->get(['permissible_id', 'level']);
    }
}
