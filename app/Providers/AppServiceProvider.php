<?php

namespace App\Providers;

use App\Models\Folder;
use App\Models\Group;
use App\Models\Icon;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\AccessService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // نفس كاش الصلاحيات طول الـ request
        $this->app->scoped(AccessService::class);
    }

    public function boot(): void
    {
        // أسماء قصيرة بتتخزن في أعمدة *_type
        Relation::morphMap([
            'user'   => User::class,
            'group'  => Group::class,
            'folder' => Folder::class,
            'file'   => StoredFile::class,
        ]);

        // الأيقونات + فولدرات الشريط الجانبي (المسموحة للمستخدم الحالي بس)
        View::composer(['layouts.dms', 'folders.show', 'search.index'], function ($view) {
            $user = auth()->user();
            if (!$user) {
                return;
            }

            $request = request();
            $data = $request->attributes->get('dms_view_data');

            if (!$data) {
                $root = $user->isAdmin()
                    ? Folder::whereNull('parent_id')
                    : app(AccessService::class)->topLevelFolders($user);

                $data = [
                    'icons'       => Icon::orderBy('name')->get(),
                    'rootFolders' => $root->with(['icon', 'children'])->orderBy('name')->get(),
                ];
                $request->attributes->set('dms_view_data', $data);
            }

            $view->with($data);
        });
    }
}
