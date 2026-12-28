<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SetLocale::class,
        ]);

        $middleware->alias([
            'active'   => \App\Http\Middleware\EnsureUserIsActive::class,
            'admin'    => \App\Http\Middleware\EnsureUserIsAdmin::class,
            'super'    => \App\Http\Middleware\EnsureUserIsSuperAdmin::class,
            'perm'     => \App\Http\Middleware\EnsurePermission::class,
            'treasury' => \App\Http\Middleware\EnsureTreasuryAccess::class,
            'hr'       => \App\Http\Middleware\EnsureHrAccess::class,
            'crm'      => \App\Http\Middleware\EnsureCrmAccess::class,
            'tasks'    => \App\Http\Middleware\EnsureTasksAccess::class,
            'imports'  => \App\Http\Middleware\EnsureImportsAccess::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
