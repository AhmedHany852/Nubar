<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\Group;
use App\Models\Permission;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function edit(string $type, int $id)
    {
        $item = $this->resolve($type, $id);

        $direct = Permission::with('grantee')
            ->where('permissible_type', $type)->where('permissible_id', $id)
            ->get();

        // الصلاحيات الموروثة من الفولدرات الأعلى
        $start     = $type === 'folder' ? $item->parent : $item->folder;
        $ancestors = $start ? collect($start->breadcrumbs()) : collect();

        $inherited = Permission::with(['grantee', 'permissible'])
            ->where('permissible_type', 'folder')
            ->whereIn('permissible_id', $ancestors->pluck('id'))
            ->get();

        return view('admin.permissions.edit', [
            'type'      => $type,
            'item'      => $item,
            'direct'    => $direct,
            'inherited' => $inherited,
            'users'     => User::where('is_active', true)->orderBy('name')->get(),
            'groups'    => Group::orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, string $type, int $id)
    {
        $item = $this->resolve($type, $id);

        $data = $request->validate([
            'grantee' => ['required', 'regex:/^(user|group):\d+$/'],
            'level'   => 'required|in:view,edit',
        ]);

        [$granteeType, $granteeId] = explode(':', $data['grantee']);

        $exists = $granteeType === 'user'
            ? User::whereKey($granteeId)->exists()
            : Group::whereKey($granteeId)->exists();
        abort_unless($exists, 422);

        Permission::updateOrCreate(
            [
                'permissible_type' => $type,
                'permissible_id'   => $item->id,
                'grantee_type'     => $granteeType,
                'grantee_id'       => $granteeId,
            ],
            ['level' => $data['level'], 'created_by' => auth()->id()]
        );

        ActivityLog::record('permission_granted', $item, $data);

        return back()->with('success', 'تم حفظ الصلاحية');
    }

    public function destroy(Permission $permission)
    {
        ActivityLog::record('permission_revoked', null, $permission->only([
            'permissible_type', 'permissible_id', 'grantee_type', 'grantee_id',
        ]));
        $permission->delete();

        return back()->with('success', 'تم سحب الصلاحية');
    }

    private function resolve(string $type, int $id): Folder|StoredFile
    {
        return $type === 'folder' ? Folder::findOrFail($id) : StoredFile::findOrFail($id);
    }
}
