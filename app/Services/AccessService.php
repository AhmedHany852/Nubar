<?php

namespace App\Services;

use App\Models\Folder;
use App\Models\Permission;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * قواعد الوصول:
 *  1) الادمن والسوبر ادمن: وصول كامل لكل الملفات والفولدرات.
 *  2) منشئ الفولدر / رافع الملف: تعديل كامل على اللي أنشأه.
 *  3) الصلاحية على فولدر بتتوارث لكل اللي جواه.
 *  4) الصلاحية بتتدي لمستخدم أو لمجموعة بمستويين: view < edit.
 *  5) غير كده: مفيش وصول.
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

    /** [folder_id => level] لكل الفولدرات المتاحة للمستخدم (شامل الموروث) */
    public function folderLevels(User $user): array
    {
        return $this->folderCache[$user->id] ??= $this->buildFolderLevels($user);
    }

    /** [file_id => level] للصلاحيات المباشرة على ملفات */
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
        if ($user->isAdmin() || $file->uploaded_by === $user->id) {
            return self::EDIT;
        }
        return max(
            $this->folderLevels($user)[$file->folder_id] ?? self::NONE,
            $this->fileGrants($user)[$file->id] ?? self::NONE
        );
    }

    /** فولدرات "المشاركة معي": المتاحة وأبوها مش متاح (أو جذر) */
    public function topLevelFolders(User $user): Builder
    {
        $ids = array_keys($this->folderLevels($user));

        return Folder::whereIn('id', $ids)->where(function ($q) use ($ids) {
            $q->whereNull('parent_id')->orWhereNotIn('parent_id', $ids);
        });
    }

    /** ملفات متاحة للمستخدم لكن فولدرها مش متاح له (أو من غير فولدر) */
    public function sharedRootFiles(User $user): Builder
    {
        $ids = array_keys($this->folderLevels($user));

        return StoredFile::visibleTo($user)->where(function ($q) use ($ids) {
            $q->whereNull('folder_id')->orWhereNotIn('folder_id', $ids);
        });
    }

    /** الفولدرات اللي المستخدم يقدر ينقل/يرفع فيها: [id => 'أ › ب › ج'] */
    public function editableFolderPaths(User $user): array
    {
        $all    = Folder::get(['id', 'parent_id', 'name'])->keyBy('id');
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
                array_unshift($parts, $cur->name);
                $cur = $all->get($cur->parent_id);
            }
            $out[$folder->id] = implode(' › ', $parts);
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

        if (!$levels) {
            return [];
        }

        // توريث الصلاحية لكل الأبناء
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
