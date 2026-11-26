<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Group;
use App\Models\Permission;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GroupController extends Controller
{
    public function index()
    {
        $groups = Group::withCount('users')->orderBy('name')->get();

        return view('admin.groups.index', compact('groups'));
    }

    public function create()
    {
        return view('admin.groups.form', ['group' => new Group(), 'users' => User::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $group = Group::create(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        $group->users()->sync($data['users'] ?? []);
        ActivityLog::record('group_created', $group);

        return redirect()->route('admin.groups.index')->with('success', 'تم إنشاء المجموعة');
    }

    public function edit(Group $group)
    {
        return view('admin.groups.form', ['group' => $group, 'users' => User::orderBy('name')->get()]);
    }

    public function update(Request $request, Group $group)
    {
        $data = $this->validated($request, $group);

        $group->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        $group->users()->sync($data['users'] ?? []);
        ActivityLog::record('group_updated', $group);

        return redirect()->route('admin.groups.index')->with('success', 'تم حفظ المجموعة');
    }

    public function destroy(Group $group)
    {
        Permission::where('grantee_type', 'group')->where('grantee_id', $group->id)->delete();
        $group->users()->detach();
        ActivityLog::record('group_deleted', $group);
        $group->delete();

        return redirect()->route('admin.groups.index')->with('success', 'تم حذف المجموعة');
    }

    private function validated(Request $request, ?Group $group = null): array
    {
        return $request->validate([
            'name'        => ['required', 'string', 'max:255', Rule::unique('groups', 'name')->ignore($group?->id)],
            'description' => 'nullable|string|max:255',
            'users'       => 'array',
            'users.*'     => 'exists:users,id',
        ]);
    }
}
