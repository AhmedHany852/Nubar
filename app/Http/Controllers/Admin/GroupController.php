<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use App\Services\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index()
    {
        Group::hasPermissionsColumn();
        $groups = Group::withCount('users')->orderBy('name')->get();
        return view('admin.groups.index', compact('groups'));
    }

    public function create(Request $request)
    {
        return view('admin.groups.form', [
            'group'             => new Group(),
            'users'             => User::orderBy('name')->get(),
            'permissionModules' => PermissionCatalog::modulesForActor($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        Group::hasPermissionsColumn();
        $data = $this->validated($request);
        $perms = PermissionCatalog::sanitize($data['permissions'] ?? [], $request->user());

        $group = Group::create([
            'name'        => trim($data['name']),
            'name_en'     => filled($data['name_en'] ?? null) ? trim($data['name_en']) : null,
            'description' => $data['description'] ?? null,
            'permissions' => $perms,
        ]);
        $group->users()->sync($data['users'] ?? []);
        ActivityLog::record('group_created', $group, ['permissions_count' => count($perms)]);

        return redirect()->route('admin.groups.index')->with('success', __('تم إنشاء المجموعة'));
    }

    public function edit(Request $request, Group $group)
    {
        Group::hasPermissionsColumn();
        return view('admin.groups.form', [
            'group'             => $group,
            'users'             => User::orderBy('name')->get(),
            'permissionModules' => PermissionCatalog::modulesForActor($request->user()),
        ]);
    }

    public function update(Request $request, Group $group)
    {
        Group::hasPermissionsColumn();
        $data = $this->validated($request, $group);
        $perms = PermissionCatalog::sanitize(
            $data['permissions'] ?? [],
            $request->user(),
            (array) ($group->permissions ?? [])
        );

        $group->update([
            'name'        => trim($data['name']),
            'name_en'     => filled($data['name_en'] ?? null) ? trim($data['name_en']) : null,
            'description' => $data['description'] ?? null,
            'permissions' => $perms,
        ]);
        $group->users()->sync($data['users'] ?? []);
        ActivityLog::record('group_updated', $group, ['permissions_count' => count($perms)]);

        return redirect()->route('admin.groups.index')->with('success', __('تم حفظ المجموعة'));
    }

    public function destroy(Group $group)
    {
        Permission::where('grantee_type', 'group')->where('grantee_id', $group->id)->delete();
        $group->users()->detach();
        ActivityLog::record('group_deleted', $group);
        $group->delete();

        return redirect()->route('admin.groups.index')->with('success', __('تم حذف المجموعة'));
    }

    private function validated(Request $request, ?Group $group = null): array
    {
        return $request->validate([
            'name'          => ['required', 'string', 'max:255', Rule::unique('groups', 'name')->ignore($group?->id)],
            'name_en'       => 'nullable|string|max:255',
            'description'   => 'nullable|string|max:255',
            'users'         => 'array',
            'users.*'       => 'exists:users,id',
            'permissions'   => 'nullable|array',
            'permissions.*' => 'string|max:80',
        ]);
    }
}
