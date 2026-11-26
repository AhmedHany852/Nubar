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
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::with('groups')->orderByRaw("case role when 'super_admin' then 0 when 'admin' then 1 else 2 end")
            ->orderBy('name')->get();

        return view('admin.users.index', ['users' => $users, 'actor' => $request->user()]);
    }

    public function create()
    {
        return view('admin.users.form', ['user' => new User(), 'groups' => Group::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();

        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'role'     => ['nullable', Rule::in($actor->isSuperAdmin() ? ['user', 'admin', 'super_admin'] : ['user'])],
            'groups'   => 'array',
            'groups.*' => 'exists:groups,id',
        ]);

        $user = new User();
        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->password = $data['password'];     // cast 'hashed'
        $user->role = $data['role'] ?? 'user';
        $user->is_active = $request->boolean('is_active', true);
        $user->email_verified_at = now();
        $user->save();

        $user->groups()->sync($data['groups'] ?? []);
        ActivityLog::record('user_created', $user, ['role' => $user->role]);

        return redirect()->route('admin.users.index')->with('success', 'تم إنشاء المستخدم');
    }

    public function edit(Request $request, User $user)
    {
        $this->authorizeEdit($request->user(), $user);

        return view('admin.users.form', ['user' => $user, 'groups' => Group::orderBy('name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $actor = $request->user();
        $this->authorizeEdit($actor, $user);

        $data = $request->validate([
            'name'     => 'required|string|max:255',
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'nullable|string|min:8',
            'role'     => ['nullable', Rule::in(['user', 'admin', 'super_admin'])],
            'groups'   => 'array',
            'groups.*' => 'exists:groups,id',
        ]);

        $isSelf = $user->is($actor);

        $user->name  = $data['name'];
        $user->email = $data['email'];
        if (!empty($data['password'])) {
            $user->password = $data['password'];
        }

        // الدور والتفعيل: للسوبر بس (والادمن على المستخدمين العاديين لتفعيل/إيقاف)، ومحدش يعدل نفسه
        if (!$isSelf) {
            if ($actor->isSuperAdmin() && !empty($data['role'])) {
                $user->role = $data['role'];
            }
            $user->is_active = $request->boolean('is_active');
        }
        $user->save();

        if ($actor->canManage($user) && !$isSelf) {
            $user->groups()->sync($data['groups'] ?? []);
        } elseif ($actor->isSuperAdmin()) {
            $user->groups()->sync($data['groups'] ?? []);
        }

        ActivityLog::record('user_updated', $user);

        return redirect()->route('admin.users.index')->with('success', 'تم حفظ التعديلات');
    }

    /** حذف مستخدم (سوبر ادمن بس): ملفاته وفولدراته بتتحول لحسابه */
    public function destroy(Request $request, User $user)
    {
        $actor = $request->user();
        abort_if($user->is($actor), 422, 'مينفعش تحذف حسابك.');

        Folder::withTrashed()->where('created_by', $user->id)->update(['created_by' => $actor->id]);
        StoredFile::withTrashed()->where('uploaded_by', $user->id)->update(['uploaded_by' => $actor->id]);
        Permission::where('grantee_type', 'user')->where('grantee_id', $user->id)->delete();
        $user->groups()->detach();

        ActivityLog::record('user_deleted', $user, ['name' => $user->name, 'email' => $user->email]);
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'تم حذف المستخدم وتحويل ملفاته لحسابك');
    }

    private function authorizeEdit(User $actor, User $target): void
    {
        abort_unless($actor->canManage($target) || $target->is($actor), 403, 'مش من صلاحياتك تعدل المستخدم ده');
    }
}
