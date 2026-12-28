<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Folder;
use App\Models\Group;
use App\Models\StoredFile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $stats = [
            'users'          => User::count(),
            'active_users'   => User::where('is_active', true)->count(),
            'admins'         => User::whereIn('role', [User::ROLE_ADMIN, User::ROLE_SUPER])->count(),
            'treasury_users' => User::where('can_access_treasury', true)->count(),
            'home_users'     => User::hasHomeColumn() ? User::where('can_access_home', true)->count() : 0,
            'hr_users'       => User::hasHrColumn() ? User::where('can_access_hr', true)->count() : 0,
            'imports_users'  => User::hasImportsColumn() ? User::where('can_access_imports', true)->count() : 0,
            'groups'         => Group::count(),
            'folders'        => Folder::count(),
            'files'          => StoredFile::count(),
            'storage'        => StoredFile::humanSize((int) StoredFile::sum('size')),
            'trashed'        => StoredFile::onlyTrashed()->count() + Folder::onlyTrashed()->count(),
        ];

        $topUploaders = User::withCount('uploads')
            ->withSum('uploads', 'size')
            ->orderByDesc('uploads_sum_size')
            ->limit(5)->get()
            ->filter(fn ($u) => $u->uploads_count > 0);

        $byType = StoredFile::select('extension', DB::raw('count(*) as total'))
            ->groupBy('extension')->orderByDesc('total')->limit(8)->get();

        $recent = auth()->user()->isSuperAdmin()
            ? ActivityLog::with('user')->latest()->limit(10)->get()
            : collect();

        return view('admin.dashboard', compact('stats', 'topUploaders', 'byType', 'recent'));
    }
}
