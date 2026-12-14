<?php

namespace App\Providers;

use App\Models\Folder;
use App\Models\Group;
use App\Models\Icon;
use App\Models\StoredFile;
use App\Models\User;
use App\Services\AccessService;
use App\Services\DbTranslationLoader;
use App\Services\TranslationManager;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Translation\Translator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TranslationManager::class);
        $this->app->scoped(AccessService::class);

        $this->app->extend('translator', function (Translator $translator, $app) {
            $loader = new DbTranslationLoader($app['files'], $app['path.lang']);
            $newTranslator = new Translator($loader, $translator->getLocale());
            $newTranslator->setFallback($translator->getFallback());
            return $newTranslator;
        });
    }

    public function boot(): void
    {
        Relation::morphMap([
            'user'   => User::class,
            'group'  => Group::class,
            'folder' => Folder::class,
            'file'   => StoredFile::class,
        ]);

        View::composer(['layouts.dms', 'home.*', 'folders.show', 'search.*', 'treasury.*', 'analytics.*'], function ($view) {
            $user = auth()->user();
            if (!$user) {
                return;
            }
            $request = request();
            $data = $request->attributes->get('dms_view_data');
            if (!$data) {
                $root = ($user->isAdmin() || $user->hasPermission('files.root_manage'))
                    ? Folder::whereNull('parent_id')
                    : app(AccessService::class)->topLevelFolders($user);

                $treasuryRoot = collect();
                if ($user->hasPermission('treasury.archive') && Folder::hasModuleColumn()) {
                    $treasuryRoot = Folder::where('module', Folder::MODULE_TREASURY)
                        ->where(function ($q) {
                            $q->whereNull('parent_id')
                                ->orWhereNotIn('parent_id', Folder::where('module', Folder::MODULE_TREASURY)->select('id'));
                        })
                        ->with('icon')
                        ->orderBy('name')
                        ->limit(60)
                        ->get();
                }

                $data = [
                    'icons'               => Icon::orderBy('name')->get(),
                    'rootFolders'         => $root->with('icon')->orderBy('name')->limit(60)->get(),
                    'treasuryRootFolders' => $treasuryRoot,
                ];
                $request->attributes->set('dms_view_data', $data);
            }
            $view->with($data);
        });
    }
}
