<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\IconController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use Illuminate\Support\Facades\Route;

// ---------- تسجيل الدخول ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

// ---------- كل المستخدمين المسجلين ----------
Route::middleware(['auth', 'active'])->group(function () {
    // الرئيسية (/) أو فولدر معين (/5)
    Route::get('/{folder?}', [FolderController::class, 'show'])
        ->whereNumber('folder')->name('folders.show');

    Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
    Route::patch('/folders/{folder}/icon', [FolderController::class, 'updateIcon'])->name('folders.icon');
    Route::patch('/folders/{folder}/rename', [FolderController::class, 'rename'])->name('folders.rename');
    Route::patch('/folders/{folder}/move', [FolderController::class, 'move'])->name('folders.move');
    Route::delete('/folders/{folder}', [FolderController::class, 'destroy'])->name('folders.destroy');

    Route::post('/files', [FileController::class, 'store'])->name('files.store');
    Route::get('/files/{file}/download', [FileController::class, 'download'])->name('files.download');
    Route::get('/files/{file}/preview', [FileController::class, 'preview'])->name('files.preview');
    Route::get('/files/{file}/raw', [FileController::class, 'raw'])->name('files.raw');
    Route::patch('/files/{file}/icon', [FileController::class, 'updateIcon'])->name('files.icon');
    Route::patch('/files/{file}/rename', [FileController::class, 'rename'])->name('files.rename');
    Route::patch('/files/{file}/move', [FileController::class, 'move'])->name('files.move');
    Route::delete('/files/{file}', [FileController::class, 'destroy'])->name('files.destroy');

    Route::post('/icons', [IconController::class, 'store'])->name('icons.store');
    Route::get('/search', [SearchController::class, 'index'])->name('search');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // الرجوع من وضع "الدخول بحساب مستخدم"
    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop'])->name('impersonate.stop');
});

// ---------- ادمن + سوبر ادمن ----------
Route::middleware(['auth', 'active', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::resource('users', Admin\UserController::class)->except(['show', 'destroy']);
    Route::resource('groups', Admin\GroupController::class)->except(['show']);

    Route::get('permissions/{type}/{id}', [Admin\PermissionController::class, 'edit'])
        ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('permissions.edit');
    Route::post('permissions/{type}/{id}', [Admin\PermissionController::class, 'store'])
        ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('permissions.store');
    Route::delete('permissions/{permission}', [Admin\PermissionController::class, 'destroy'])->name('permissions.destroy');
});

// ---------- سوبر ادمن فقط ----------
Route::middleware(['auth', 'active', 'super'])->prefix('admin')->name('admin.')->group(function () {
    Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate');

    Route::get('activity', [Admin\ActivityController::class, 'index'])->name('activity.index');

    Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash.index');
    Route::delete('trash', [Admin\TrashController::class, 'empty'])->name('trash.empty');
    Route::post('trash/{type}/{id}/restore', [Admin\TrashController::class, 'restore'])
        ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('trash.restore');
    Route::delete('trash/{type}/{id}', [Admin\TrashController::class, 'destroy'])
        ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('trash.destroy');

    Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');

    Route::get('icons', [Admin\IconManageController::class, 'index'])->name('icons.index');
    Route::put('icons/{icon}', [Admin\IconManageController::class, 'update'])->name('icons.update');
    Route::delete('icons/{icon}', [Admin\IconManageController::class, 'destroy'])->name('icons.destroy');
});
