<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\Group;
use App\Models\Permission;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\PermissionCatalog;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        Group::hasPermissionsColumn();
        User::hasPermissionsColumn();
        $hasJobTitle = User::hasJobTitleColumn();

        $q = trim((string) $request->query('q', ''));
        $role = $request->query('role');
        $status = $request->query('status');

        $users = User::with(['groups', 'hrEmployee'])
            ->when($q !== '', function ($qry) use ($q, $hasJobTitle) {
                $term = '%' . addcslashes($q, '%_\\') . '%';
                $qry->where(function ($sub) use ($term, $hasJobTitle) {
                    $sub->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                    if ($hasJobTitle) {
                        $sub->orWhere('job_title', 'like', $term);
                    }
                });
            })
            ->when(in_array($role, [User::ROLE_SUPER, User::ROLE_ADMIN, User::ROLE_USER], true), fn ($qry) => $qry->where('role', $role))
            ->when($status === 'active', fn ($qry) => $qry->where('is_active', true))
            ->when($status === 'inactive', fn ($qry) => $qry->where('is_active', false))
            ->orderByRaw("case role when 'super_admin' then 0 when 'admin' then 1 else 2 end")
            ->orderBy('name')
            ->paginate(50)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'actor' => $request->user()]);
    }

    public function create(Request $request)
    {
        Group::hasPermissionsColumn();
        return view('admin.users.form', [
            'user'              => new User(),
            'groups'            => Group::orderBy('name')->get(),
            'permissionModules' => PermissionCatalog::modulesForActor($request->user()),
        ]);
    }

    public function store(Request $request)
    {
        User::hasPermissionsColumn();
        $actor = $request->user();
        $data = $request->validate([
            'name'                => 'required|string|max:255',
            'job_title'           => 'nullable|string|max:150',
            'email'               => 'required|email|max:255|unique:users,email',
            'password'            => 'required|string|min:8',
            'role'                => ['nullable', Rule::in($actor->isSuperAdmin() ? ['user', 'admin', 'super_admin'] : ['user'])],
            'groups'              => 'array',
            'groups.*'            => 'exists:groups,id',
            'permissions'         => 'nullable|array',
            'permissions.*'       => 'string|max:80',
            'can_access_treasury' => 'nullable|boolean',
            'can_access_home'     => 'nullable|boolean',
            'can_access_hr'       => 'nullable|boolean',
            'can_access_crm'      => 'nullable|boolean',
            'can_access_tasks'    => 'nullable|boolean',
            'can_access_imports'  => 'nullable|boolean',
        ]);

        $perms = PermissionCatalog::sanitize($data['permissions'] ?? [], $actor);

        $user = new User();
        $user->name = $data['name'];
        if (User::hasJobTitleColumn()) {
            $user->job_title = filled($data['job_title'] ?? null) ? trim((string) $data['job_title']) : null;
        }
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->role = $data['role'] ?? 'user';
        $user->is_active = $request->boolean('is_active', true);

        if (User::hasPermissionsColumn()) {
            $user->permissions = $perms;
        }
        $this->syncLegacyFlags($user, $request, $perms);

        $user->email_verified_at = now();
        $user->save();

        $user->groups()->sync($data['groups'] ?? []);
        User::clearDirectoryCache();
        ActivityLog::record('user_created', $user, ['role' => $user->role]);

        return redirect()->route('admin.users.index')->with('success', __('تم إنشاء المستخدم'));
    }

    public function edit(Request $request, User $user)
    {
        $this->authorizeEdit($request->user(), $user);
        Group::hasPermissionsColumn();
        User::hasPermissionsColumn();
        User::hasJobTitleColumn();
        $user->loadMissing('hrEmployee');

        return view('admin.users.form', [
            'user'              => $user,
            'groups'            => Group::orderBy('name')->get(),
            'permissionModules' => PermissionCatalog::modulesForActor($request->user()),
        ]);
    }

    public function update(Request $request, User $user)
    {
        User::hasPermissionsColumn();
        $actor = $request->user();
        $this->authorizeEdit($actor, $user);

        $data = $request->validate([
            'name'                => 'required|string|max:255',
            'job_title'           => 'nullable|string|max:150',
            'email'               => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'            => 'nullable|string|min:8',
            'role'                => ['nullable', Rule::in(['user', 'admin', 'super_admin'])],
            'groups'              => 'array',
            'groups.*'            => 'exists:groups,id',
            'permissions'         => 'nullable|array',
            'permissions.*'       => 'string|max:80',
            'can_access_treasury' => 'nullable|boolean',
            'can_access_home'     => 'nullable|boolean',
            'can_access_hr'       => 'nullable|boolean',
            'can_access_crm'      => 'nullable|boolean',
            'can_access_tasks'    => 'nullable|boolean',
            'can_access_imports'  => 'nullable|boolean',
        ]);

        $isSelf = $user->is($actor);
        $user->name = $data['name'];
        if (User::hasJobTitleColumn()) {
            $user->job_title = filled($data['job_title'] ?? null) ? trim((string) $data['job_title']) : null;
        }
        $user->email = $data['email'];
        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }

        if (!$isSelf) {
            if ($actor->isSuperAdmin() && !empty($data['role'])) {
                $user->role = $data['role'];
            }
            $user->is_active = $request->boolean('is_active');

            if ($request->boolean('permissions_matrix_submitted')) {
                $perms = PermissionCatalog::sanitize(
                    $data['permissions'] ?? [],
                    $actor,
                    $user->directConfiguredPermissions()
                );
                if (User::hasPermissionsColumn()) {
                    $user->permissions = $perms;
                }
                $this->syncLegacyFlags($user, $request, $perms);
            } else {
                $user->can_access_treasury = $request->boolean('can_access_treasury');
                if (User::hasHomeColumn()) {
                    $user->can_access_home = $request->boolean('can_access_home');
                }
                if (User::hasHrColumn()) {
                    $user->can_access_hr = $request->boolean('can_access_hr');
                }
                if (User::hasCrmColumn()) {
                    $user->can_access_crm = $request->boolean('can_access_crm');
                }
                if (User::hasTasksColumn()) {
                    $user->can_access_tasks = $request->boolean('can_access_tasks');
                }
                if (User::hasImportsColumn()) {
                    $user->can_access_imports = $request->boolean('can_access_imports');
                }
            }
        }
        $user->save();

        if (($actor->canManage($user) && !$isSelf) || $actor->isSuperAdmin()) {
            $user->groups()->sync($data['groups'] ?? []);
        }

        User::clearDirectoryCache();
        ActivityLog::record('user_updated', $user);
        return redirect()->route('admin.users.index')->with('success', __('تم حفظ التعديلات'));
    }

    public function destroy(Request $request, User $user)
    {
        $actor = $request->user();
        abort_if($user->is($actor), 422, __('مينفعش تحذف حسابك.'));

        Folder::withTrashed()->where('created_by', $user->id)->update(['created_by' => $actor->id]);
        StoredFile::withTrashed()->where('uploaded_by', $user->id)->update(['uploaded_by' => $actor->id]);
        Permission::where('grantee_type', 'user')->where('grantee_id', $user->id)->delete();
        $user->groups()->detach();

        ActivityLog::record('user_deleted', $user, ['name' => $user->name, 'email' => $user->email]);
        $user->delete();
        User::clearDirectoryCache();

        return redirect()->route('admin.users.index')
            ->with('success', __('تم حذف المستخدم وتحويل ملفاته لحسابك'));
    }

    private function syncLegacyFlags(User $user, Request $request, array $perms): void
    {
        $hasAny = static fn (string $mod): bool => count(array_intersect(PermissionCatalog::moduleKeys($mod), $perms)) > 0;

        $user->can_access_treasury = $request->boolean('can_access_treasury') || $hasAny('treasury');
        if (User::hasHomeColumn()) {
            $user->can_access_home = $request->boolean('can_access_home') || in_array('home.view', $perms, true);
        }
        if (User::hasHrColumn()) {
            $user->can_access_hr = $request->boolean('can_access_hr') || $hasAny('hr');
        }
        if (User::hasCrmColumn()) {
            $user->can_access_crm = $request->boolean('can_access_crm') || $hasAny('crm');
        }
        if (User::hasTasksColumn()) {
            $user->can_access_tasks = $request->boolean('can_access_tasks') || $hasAny('tasks');
        }
        if (User::hasImportsColumn()) {
            $user->can_access_imports = $request->boolean('can_access_imports') || $hasAny('imports');
        }
    }

    private function authorizeEdit(User $actor, User $target): void
    {
        abort_unless($actor->canManage($target) || $target->is($actor), 403, __('مش من صلاحياتك تعدل المستخدم ده'));
    }
}
