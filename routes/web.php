<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\Crm;
use App\Http\Controllers\FileController;
use App\Http\Controllers\FolderController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\Hr;
use App\Http\Controllers\IconController;
use App\Http\Controllers\ImpersonationController;
use App\Http\Controllers\Imports;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\LookupController;
use App\Http\Controllers\MyDashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Tasks;
use App\Http\Controllers\Treasury;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::post('/locale', [LocaleController::class, 'switch'])->name('locale.switch');

$servePublicMedia = function (string $path) {
    $clean = ltrim(str_replace('\\', '/', $path), '/');
    if (str_contains($clean, '..') || str_contains($clean, "\0")) {
        abort(404);
    }
    if (!preg_match('#^(company|icons)/[A-Za-z0-9._-]+$#', $clean)) {
        abort(404);
    }
    $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
    $mimes = [
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'webp' => 'image/webp',
        'gif'  => 'image/gif',
        'ico'  => 'image/x-icon',
    ];
    if (!isset($mimes[$ext]) || !Storage::disk('public')->exists($clean)) {
        abort(404);
    }

    return response()->file(Storage::disk('public')->path($clean), [
        'Content-Type'           => $mimes[$ext],
        'Cache-Control'          => 'public, max-age=604800',
        'X-Content-Type-Options' => 'nosniff',
    ]);
};

Route::get('/media/{path}', $servePublicMedia)->where('path', '.*')->name('media.public');
Route::get('/storage/{path}', $servePublicMedia)->where('path', '.*');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/', [HomeController::class, 'index'])->name('home');
    Route::get('/home', [HomeController::class, 'page'])->name('home.page');
    Route::get('/my-dashboard', [MyDashboardController::class, 'index'])->name('my_dashboard.index');
    Route::get('/my-dashboard/responsible-report', [MyDashboardController::class, 'responsibleReport'])->name('my_dashboard.responsible_report');
    Route::get('/files/{folder?}', [FolderController::class, 'show'])
        ->whereNumber('folder')->name('folders.show');
    Route::get('/{folder}', [FolderController::class, 'show'])->whereNumber('folder');
    Route::post('/folders', [FolderController::class, 'store'])->name('folders.store');
    Route::post('/folders/quick', [FolderController::class, 'quickStore'])->name('folders.quick');
    Route::post('/treasury/quick-sheet', [Treasury\TreasuryController::class, 'quickSheet'])->name('treasury.quick_sheet');
    Route::post('/hr/quick-department', [Hr\HrEmployeeController::class, 'storeDepartment'])->name('hr.quick_department');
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
    Route::get('/search/content', [SearchController::class, 'content'])->middleware('perm:files.search_content')->name('search.content');

    Route::middleware('throttle:120,1')->prefix('lookup')->name('lookup.')->group(function () {
        Route::get('/users', [LookupController::class, 'users'])->name('users');
        Route::post('/quick-user', [LookupController::class, 'quickUser'])->name('quick_user');
        Route::get('/crm-accounts', [LookupController::class, 'crmAccounts'])->name('crm_accounts');
        Route::get('/crm-deals', [LookupController::class, 'crmDeals'])->name('crm_deals');
    });

    Route::get('/files-analytics', [AnalyticsController::class, 'files'])->middleware('perm:files.analytics')->name('files.analytics');
    Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');

    Route::get('admin/permissions/{type}/{id}', [Admin\PermissionController::class, 'edit'])
        ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('admin.permissions.edit');
    Route::post('admin/permissions/{type}/{id}', [Admin\PermissionController::class, 'store'])
        ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('admin.permissions.store');
    Route::delete('admin/permissions/{permission}', [Admin\PermissionController::class, 'destroy'])
        ->name('admin.permissions.destroy');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    Route::post('/impersonate/stop', [ImpersonationController::class, 'stop'])->name('impersonate.stop');
});

Route::middleware(['auth', 'active', 'treasury'])->prefix('treasury')->name('treasury.')->group(function () {
    Route::middleware('perm:treasury.view')->group(function () {
        Route::get('/', [Treasury\TreasuryController::class, 'index'])->name('index');
        Route::post('/sheets', [Treasury\TreasuryController::class, 'storeSheet'])->name('sheets.store');
        Route::patch('/sheets/{sheet}', [Treasury\TreasuryController::class, 'updateSheet'])->name('sheets.update');

        Route::post('/lines', [Treasury\TreasuryLineController::class, 'store'])->name('lines.store');
        Route::put('/lines/{line}', [Treasury\TreasuryLineController::class, 'update'])->name('lines.update');
        Route::patch('/lines/{line}/invoice-status', [Treasury\TreasuryLineController::class, 'toggleInvoiceStatus'])->name('lines.toggle_invoice');
        Route::delete('/lines/{line}', [Treasury\TreasuryLineController::class, 'destroy'])->name('lines.destroy');

        Route::post('/lines/{line}/attachments', [Treasury\TreasuryAttachmentController::class, 'store'])->name('attachments.store');
        Route::get('/attachments/{attachment}/download', [Treasury\TreasuryAttachmentController::class, 'download'])->name('attachments.download');
        Route::get('/attachments/{attachment}/preview', [Treasury\TreasuryAttachmentController::class, 'preview'])->name('attachments.preview');
        Route::get('/attachments/{attachment}/raw', [Treasury\TreasuryAttachmentController::class, 'raw'])->name('attachments.raw');
        Route::delete('/attachments/{attachment}', [Treasury\TreasuryAttachmentController::class, 'destroy'])->name('attachments.destroy');

        Route::get('/export', [Treasury\TreasuryExcelController::class, 'export'])->name('excel.export');
        Route::get('/template', [Treasury\TreasuryExcelController::class, 'template'])->name('excel.template');
        Route::post('/import', [Treasury\TreasuryExcelController::class, 'import'])->name('excel.import');
        Route::post('/quick-option', [Treasury\TreasuryController::class, 'quickOption'])->name('quick_option');
    });

    Route::middleware('perm:treasury.custodies')->prefix('custodies')->name('custodies.')->group(function () {
        Route::get('/', [Treasury\TreasuryCustodyController::class, 'index'])->name('index');
        Route::get('/export', [Treasury\TreasuryCustodyController::class, 'export'])->name('export');
        Route::get('/template', [Treasury\TreasuryCustodyController::class, 'template'])->name('template');
        Route::post('/import', [Treasury\TreasuryCustodyController::class, 'import'])->name('import');
        Route::post('/', [Treasury\TreasuryCustodyController::class, 'store'])->name('store');
        Route::post('/quick-employee', [Treasury\TreasuryCustodyController::class, 'quickEmployee'])->name('quick_employee');
        Route::post('/quick-sheet', [Treasury\TreasuryCustodyController::class, 'quickSheet'])->name('quick_sheet');
        Route::post('/{custody}/settle', [Treasury\TreasuryCustodyController::class, 'settle'])->name('settle');
        Route::get('/settlements/{settlement}/attachment', [Treasury\TreasuryCustodyController::class, 'downloadAttachment'])->name('settlements.download');
        Route::delete('/settlements/{settlement}', [Treasury\TreasuryCustodyController::class, 'destroySettlement'])->name('settlements.destroy');
        Route::delete('/{custody}', [Treasury\TreasuryCustodyController::class, 'destroy'])->name('destroy');
    });

    Route::get('/custodies/responsible-report', [Treasury\TreasuryCustodyController::class, 'responsibleReport'])
        ->middleware('perm:treasury.custodies,treasury.responsible_report')
        ->name('custodies.responsible_report');

    Route::get('/analytics', [AnalyticsController::class, 'treasury'])->middleware('perm:treasury.analytics')->name('analytics');
    Route::get('/sector-report', [AnalyticsController::class, 'sectorReport'])->middleware('perm:treasury.sector_report')->name('sector_report');
    Route::get('/archive/{folder?}', [FolderController::class, 'treasuryArchive'])
        ->middleware('perm:treasury.archive')->whereNumber('folder')->name('archive');
});

Route::middleware(['auth', 'active'])->prefix('my-custodies')->name('my_custodies.')->group(function () {
    Route::get('/', [Treasury\TreasuryCustodyController::class, 'myCustodies'])->name('index');
    Route::post('/{custody}/accept', [Treasury\TreasuryCustodyController::class, 'accept'])->name('accept');
    Route::post('/{custody}/reject', [Treasury\TreasuryCustodyController::class, 'reject'])->name('reject');
});

Route::middleware(['auth', 'active', 'perm:treasury.settings'])->prefix('treasury/settings')->name('treasury.settings.')->group(function () {
    Route::get('/', [Treasury\TreasurySettingsController::class, 'index'])->name('index');
    Route::post('/options', [Treasury\TreasurySettingsController::class, 'store'])->name('options.store');
    Route::put('/options/{option}', [Treasury\TreasurySettingsController::class, 'update'])->name('options.update');
    Route::delete('/options/{option}', [Treasury\TreasurySettingsController::class, 'destroy'])->name('options.destroy');
    Route::post('/sector-leaders', [Treasury\TreasurySettingsController::class, 'storeSectorLeader'])->name('sector_leaders.store');
    Route::put('/sector-leaders/{leader}', [Treasury\TreasurySettingsController::class, 'updateSectorLeader'])->name('sector_leaders.update');
    Route::delete('/sector-leaders/{leader}', [Treasury\TreasurySettingsController::class, 'destroySectorLeader'])->name('sector_leaders.destroy');
});

Route::middleware(['auth', 'active', 'hr'])->prefix('hr')->name('hr.')->group(function () {
    Route::post('/quick-employee', [Hr\HrEmployeeController::class, 'quickStore'])->name('quick_employee');

    Route::middleware('perm:hr.employees')->group(function () {
        Route::get('/', [Hr\HrEmployeeController::class, 'index'])->name('employees.index');
        Route::post('/employees', [Hr\HrEmployeeController::class, 'store'])->name('employees.store');
        Route::put('/employees/{employee}', [Hr\HrEmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [Hr\HrEmployeeController::class, 'destroy'])->name('employees.destroy');
        Route::post('/departments', [Hr\HrEmployeeController::class, 'storeDepartment'])->name('departments.store');
        Route::delete('/departments/{department}', [Hr\HrEmployeeController::class, 'destroyDepartment'])->name('departments.destroy');
    });

    Route::middleware('perm:hr.attendance')->group(function () {
        Route::get('/attendance', [Hr\HrAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [Hr\HrAttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance/mark-all', [Hr\HrAttendanceController::class, 'markAllPresent'])->name('attendance.markAll');
    });

    Route::middleware('perm:hr.leaves')->group(function () {
        Route::get('/leaves', [Hr\HrLeaveAdvanceController::class, 'index'])->name('leaves.index');
        Route::post('/leaves', [Hr\HrLeaveAdvanceController::class, 'storeLeave'])->name('leaves.store');
        Route::patch('/leaves/{leave}/status', [Hr\HrLeaveAdvanceController::class, 'updateLeaveStatus'])->name('leaves.status');
        Route::post('/advances', [Hr\HrLeaveAdvanceController::class, 'storeAdvance'])->name('advances.store');
        Route::put('/advances/{advance}', [Hr\HrLeaveAdvanceController::class, 'updateAdvance'])->name('advances.update');
        Route::delete('/advances/{advance}', [Hr\HrLeaveAdvanceController::class, 'destroyAdvance'])->name('advances.destroy');
    });

    Route::get('/telecom', [Hr\HrTelecomController::class, 'index'])->middleware('perm:hr.telecom')->name('telecom.index');
    Route::get('/total-cards', [Hr\HrTelecomController::class, 'index'])->middleware('perm:hr.total_cards')->defaults('category', 'total_card')->name('total_cards.index');
    Route::middleware('perm:hr.telecom,hr.total_cards')->group(function () {
        Route::post('/telecom/lines', [Hr\HrTelecomController::class, 'storeLine'])->name('telecom.lines.store');
        Route::put('/telecom/lines/{line}', [Hr\HrTelecomController::class, 'updateLine'])->name('telecom.lines.update');
        Route::delete('/telecom/lines/{line}', [Hr\HrTelecomController::class, 'destroyLine'])->name('telecom.lines.destroy');
        Route::post('/telecom/bills/bulk', [Hr\HrTelecomController::class, 'storeBulkBills'])->name('telecom.bills.bulk');
        Route::post('/telecom/bills/single', [Hr\HrTelecomController::class, 'storeSingleBill'])->name('telecom.bills.single');
        Route::put('/telecom/bills/{bill}', [Hr\HrTelecomController::class, 'updateBill'])->name('telecom.bills.update');
        Route::post('/telecom/bills/import', [Hr\HrTelecomController::class, 'importCsv'])->name('telecom.bills.import');
        Route::delete('/telecom/bills/{bill}', [Hr\HrTelecomController::class, 'destroyBill'])->name('telecom.bills.destroy');
    });

    Route::middleware('perm:hr.payroll')->group(function () {
        Route::get('/payroll', [Hr\HrPayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/generate', [Hr\HrPayrollController::class, 'generate'])->name('payroll.generate');
        Route::patch('/payroll/items/{item}', [Hr\HrPayrollController::class, 'updateItem'])->name('payroll.items.update');
        Route::post('/payroll/{run}/approve', [Hr\HrPayrollController::class, 'approve'])->name('payroll.approve');
        Route::post('/payroll/{run}/pay', [Hr\HrPayrollController::class, 'markPaid'])->name('payroll.pay');
        Route::get('/payroll/{run}/payslip/{item}', [Hr\HrPayrollController::class, 'payslip'])->name('payroll.payslip');
        Route::get('/payroll/{run}/export', [Hr\HrPayrollController::class, 'exportCsv'])->name('payroll.export');
    });

    Route::get('/analytics', [Hr\HrAnalyticsController::class, 'index'])->middleware('perm:hr.analytics')->name('analytics');

    Route::middleware('perm:hr.settings')->group(function () {
        Route::get('/settings', [Hr\HrSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [Hr\HrSettingsController::class, 'update'])->name('settings.update');
        Route::post('/settings/recalculate-insurance', [Hr\HrSettingsController::class, 'recalculateInsurance'])->name('settings.recalculateInsurance');
    });
});

Route::middleware(['auth', 'active', 'crm'])->prefix('crm')->name('crm.')->group(function () {
    Route::post('/quick-account', [Crm\CrmAccountController::class, 'quickStore'])->name('accounts.quick');
    Route::post('/quick-stage', [Crm\CrmSettingsController::class, 'quickStage'])->name('stages.quick');
    Route::post('/quick-product', [Crm\CrmSettingsController::class, 'quickProduct'])->name('products.quick');

    Route::middleware('perm:crm.deals')->group(function () {
        Route::get('/', [Crm\CrmDealController::class, 'index'])->name('deals.index');
        Route::get('/deals/export', [Crm\CrmDealController::class, 'exportCsv'])->name('deals.export');
        Route::get('/deals/{deal}', [Crm\CrmDealController::class, 'show'])->name('deals.show');
        Route::post('/deals', [Crm\CrmDealController::class, 'store'])->name('deals.store');
        Route::put('/deals/{deal}', [Crm\CrmDealController::class, 'update'])->name('deals.update');
        Route::patch('/deals/{deal}/move', [Crm\CrmDealController::class, 'moveStage'])->name('deals.move');
        Route::post('/deals/{deal}/treasury', [Crm\CrmDealController::class, 'postToTreasury'])->name('deals.treasury');
        Route::delete('/deals/{deal}', [Crm\CrmDealController::class, 'destroy'])->name('deals.destroy');
    });

    Route::middleware('perm:crm.leads')->group(function () {
        Route::get('/leads', [Crm\CrmLeadController::class, 'index'])->name('leads.index');
        Route::get('/leads/export', [Crm\CrmLeadController::class, 'exportCsv'])->name('leads.export');
        Route::post('/leads', [Crm\CrmLeadController::class, 'store'])->name('leads.store');
        Route::put('/leads/{lead}', [Crm\CrmLeadController::class, 'update'])->name('leads.update');
        Route::post('/leads/{lead}/convert', [Crm\CrmLeadController::class, 'convert'])->name('leads.convert');
        Route::delete('/leads/{lead}', [Crm\CrmLeadController::class, 'destroy'])->name('leads.destroy');
    });

    Route::middleware('perm:crm.accounts')->group(function () {
        Route::get('/accounts', [Crm\CrmAccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/{account}', [Crm\CrmAccountController::class, 'show'])->name('accounts.show');
        Route::post('/accounts', [Crm\CrmAccountController::class, 'store'])->name('accounts.store');
        Route::put('/accounts/{account}', [Crm\CrmAccountController::class, 'update'])->name('accounts.update');
        Route::delete('/accounts/{account}', [Crm\CrmAccountController::class, 'destroy'])->name('accounts.destroy');
        Route::post('/accounts/{account}/contacts', [Crm\CrmAccountController::class, 'storeContact'])->name('accounts.contacts.store');
        Route::delete('/contacts/{contact}', [Crm\CrmAccountController::class, 'destroyContact'])->name('contacts.destroy');
    });

    Route::middleware('perm:crm.quotes')->group(function () {
        Route::get('/quotes', [Crm\CrmQuoteController::class, 'index'])->name('quotes.index');
        Route::get('/quotes/{quote}', [Crm\CrmQuoteController::class, 'show'])->name('quotes.show');
        Route::post('/quotes', [Crm\CrmQuoteController::class, 'store'])->name('quotes.store');
        Route::patch('/quotes/{quote}/status', [Crm\CrmQuoteController::class, 'updateStatus'])->name('quotes.status');
        Route::post('/quotes/{quote}/treasury', [Crm\CrmQuoteController::class, 'postToTreasury'])->name('quotes.treasury');
        Route::delete('/quotes/{quote}', [Crm\CrmQuoteController::class, 'destroy'])->name('quotes.destroy');
    });

    Route::middleware('perm:crm.activities')->group(function () {
        Route::get('/activities', [Crm\CrmActivityController::class, 'index'])->name('activities.index');
        Route::post('/activities', [Crm\CrmActivityController::class, 'store'])->name('activities.store');
        Route::patch('/activities/{activity}/complete', [Crm\CrmActivityController::class, 'complete'])->name('activities.complete');
        Route::delete('/activities/{activity}', [Crm\CrmActivityController::class, 'destroy'])->name('activities.destroy');
    });

    Route::middleware('perm:crm.tickets')->group(function () {
        Route::get('/tickets', [Crm\CrmTicketController::class, 'index'])->name('tickets.index');
        Route::post('/tickets', [Crm\CrmTicketController::class, 'store'])->name('tickets.store');
        Route::patch('/tickets/{ticket}/status', [Crm\CrmTicketController::class, 'updateStatus'])->name('tickets.status');
        Route::delete('/tickets/{ticket}', [Crm\CrmTicketController::class, 'destroy'])->name('tickets.destroy');
    });

    Route::get('/analytics', [Crm\CrmAnalyticsController::class, 'index'])->middleware('perm:crm.analytics')->name('analytics');

    Route::middleware('perm:crm.settings')->group(function () {
        Route::get('/settings', [Crm\CrmSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/config', [Crm\CrmSettingsController::class, 'updateConfig'])->name('settings.config');
        Route::post('/settings/stages', [Crm\CrmSettingsController::class, 'storeStage'])->name('settings.stages.store');
        Route::delete('/settings/stages/{stage}', [Crm\CrmSettingsController::class, 'destroyStage'])->name('settings.stages.destroy');
        Route::post('/settings/products', [Crm\CrmSettingsController::class, 'storeProduct'])->name('settings.products.store');
        Route::delete('/settings/products/{product}', [Crm\CrmSettingsController::class, 'destroyProduct'])->name('settings.products.destroy');
    });
});

Route::middleware(['auth', 'active', 'tasks'])->prefix('tasks')->name('tasks.')->group(function () {
    Route::post('/quick-board', [Tasks\TaskSettingsController::class, 'quickBoard'])->name('boards.quick');
    Route::get('/followups', [Tasks\TaskFollowupController::class, 'index'])->middleware('perm:tasks.followups')->name('followups');
    Route::get('/analytics', [Tasks\TaskAnalyticsController::class, 'index'])->middleware('perm:tasks.analytics')->name('analytics');

    Route::middleware('perm:tasks.settings')->group(function () {
        Route::get('/settings', [Tasks\TaskSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings/config', [Tasks\TaskSettingsController::class, 'updateConfig'])->name('settings.config');
        Route::post('/settings/boards', [Tasks\TaskSettingsController::class, 'storeBoard'])->name('settings.boards.store');
        Route::delete('/settings/boards/{board}', [Tasks\TaskSettingsController::class, 'destroyBoard'])->name('settings.boards.destroy');
    });

    Route::middleware('perm:tasks.board')->group(function () {
        Route::get('/', [Tasks\TaskController::class, 'index'])->name('index');
        Route::get('/export', [Tasks\TaskController::class, 'exportCsv'])->name('export');
        Route::post('/', [Tasks\TaskController::class, 'store'])->name('store');
        Route::get('/{task}', [Tasks\TaskController::class, 'show'])->whereNumber('task')->name('show');
        Route::put('/{task}', [Tasks\TaskController::class, 'update'])->whereNumber('task')->name('update');
        Route::patch('/{task}/move', [Tasks\TaskController::class, 'moveStatus'])->whereNumber('task')->name('move');
        Route::delete('/{task}', [Tasks\TaskController::class, 'destroy'])->whereNumber('task')->name('destroy');

        Route::post('/{task}/checklists', [Tasks\TaskController::class, 'storeChecklist'])->whereNumber('task')->name('checklists.store');
        Route::patch('/{task}/checklists/{checklist}/toggle', [Tasks\TaskController::class, 'toggleChecklist'])->whereNumber('task')->whereNumber('checklist')->name('checklists.toggle');
        Route::delete('/{task}/checklists/{checklist}', [Tasks\TaskController::class, 'destroyChecklist'])->whereNumber('task')->whereNumber('checklist')->name('checklists.destroy');

        Route::post('/{task}/attachments', [Tasks\TaskController::class, 'uploadAttachment'])->whereNumber('task')->name('attachments.store');
        Route::get('/{task}/attachments/{attachment}/download', [Tasks\TaskController::class, 'downloadAttachment'])->whereNumber('task')->whereNumber('attachment')->name('attachments.download');
        Route::delete('/{task}/attachments/{attachment}', [Tasks\TaskController::class, 'destroyAttachment'])->whereNumber('task')->whereNumber('attachment')->name('attachments.destroy');
    });

    Route::middleware('perm:tasks.followups,tasks.board')->group(function () {
        Route::post('/{task}/followups', [Tasks\TaskFollowupController::class, 'store'])->whereNumber('task')->name('followups.store');
        Route::delete('/{task}/followups/{followup}', [Tasks\TaskFollowupController::class, 'destroy'])->whereNumber('task')->whereNumber('followup')->name('followups.destroy');
    });
});

Route::middleware(['auth', 'active', 'imports'])->prefix('imports')->name('imports.')->group(function () {
    Route::post('/quick-supplier', [Imports\ImportSupplierController::class, 'quickStore'])->name('suppliers.quick');
    Route::get('/analytics', [Imports\ImportAnalyticsController::class, 'index'])->middleware('perm:imports.analytics')->name('analytics');

    Route::middleware('perm:imports.settings')->group(function () {
        Route::get('/settings', [Imports\ImportSettingsController::class, 'index'])->name('settings.index');
        Route::put('/settings', [Imports\ImportSettingsController::class, 'update'])->name('settings.update');
    });

    Route::middleware('perm:imports.suppliers')->prefix('suppliers')->name('suppliers.')->group(function () {
        Route::get('/', [Imports\ImportSupplierController::class, 'index'])->name('index');
        Route::post('/', [Imports\ImportSupplierController::class, 'store'])->name('store');
        Route::put('/{supplier}', [Imports\ImportSupplierController::class, 'update'])->whereNumber('supplier')->name('update');
        Route::delete('/{supplier}', [Imports\ImportSupplierController::class, 'destroy'])->whereNumber('supplier')->name('destroy');
    });

    Route::middleware('perm:imports.shipments')->group(function () {
        Route::get('/', [Imports\ImportShipmentController::class, 'index'])->name('shipments.index');
        Route::get('/export', [Imports\ImportShipmentController::class, 'exportCsv'])->name('shipments.export');
        Route::post('/shipments', [Imports\ImportShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}', [Imports\ImportShipmentController::class, 'show'])->whereNumber('shipment')->name('shipments.show');
        Route::put('/shipments/{shipment}', [Imports\ImportShipmentController::class, 'update'])->whereNumber('shipment')->name('shipments.update');
        Route::patch('/shipments/{shipment}/stage', [Imports\ImportShipmentController::class, 'moveStage'])->whereNumber('shipment')->name('shipments.stage');
        Route::delete('/shipments/{shipment}', [Imports\ImportShipmentController::class, 'destroy'])->whereNumber('shipment')->name('shipments.destroy');

        Route::post('/shipments/{shipment}/items', [Imports\ImportShipmentController::class, 'storeItem'])->whereNumber('shipment')->name('shipments.items.store');
        Route::delete('/shipments/{shipment}/items/{item}', [Imports\ImportShipmentController::class, 'destroyItem'])->whereNumber('shipment')->whereNumber('item')->name('shipments.items.destroy');

        Route::post('/shipments/{shipment}/attachments', [Imports\ImportShipmentController::class, 'uploadAttachment'])->whereNumber('shipment')->name('shipments.attachments.store');
        Route::get('/shipments/{shipment}/attachments/{attachment}/download', [Imports\ImportShipmentController::class, 'downloadAttachment'])->whereNumber('shipment')->whereNumber('attachment')->name('shipments.attachments.download');
        Route::delete('/shipments/{shipment}/attachments/{attachment}', [Imports\ImportShipmentController::class, 'destroyAttachment'])->whereNumber('shipment')->whereNumber('attachment')->name('shipments.attachments.destroy');
    });

    Route::middleware('perm:imports.bank')->prefix('bank-documents')->name('bank.')->group(function () {
        Route::get('/', [Imports\ImportBankDocumentController::class, 'index'])->name('index');
        Route::get('/export', [Imports\ImportBankDocumentController::class, 'exportCsv'])->name('export');
        Route::post('/', [Imports\ImportBankDocumentController::class, 'store'])->name('store');
        Route::put('/{bankDocument}', [Imports\ImportBankDocumentController::class, 'update'])->whereNumber('bankDocument')->name('update');
        Route::patch('/{bankDocument}/link', [Imports\ImportBankDocumentController::class, 'linkShipment'])->whereNumber('bankDocument')->name('link');
        Route::post('/{bankDocument}/treasury', [Imports\ImportBankDocumentController::class, 'postToTreasury'])->whereNumber('bankDocument')->name('treasury');
        Route::get('/{bankDocument}/download', [Imports\ImportBankDocumentController::class, 'download'])->whereNumber('bankDocument')->name('download');
        Route::delete('/{bankDocument}', [Imports\ImportBankDocumentController::class, 'destroy'])->whereNumber('bankDocument')->name('destroy');
    });

    Route::middleware('perm:imports.costs')->group(function () {
        Route::post('/shipments/{shipment}/costs', [Imports\ImportShipmentController::class, 'storeCost'])->whereNumber('shipment')->name('shipments.costs.store');
        Route::post('/shipments/{shipment}/costs/{cost}/treasury', [Imports\ImportShipmentController::class, 'postCostToTreasury'])->whereNumber('shipment')->whereNumber('cost')->name('shipments.costs.treasury');
        Route::delete('/shipments/{shipment}/costs/{cost}', [Imports\ImportShipmentController::class, 'destroyCost'])->whereNumber('shipment')->whereNumber('cost')->name('shipments.costs.destroy');
    });
});

Route::middleware(['auth', 'active'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [Admin\DashboardController::class, 'index'])->middleware('perm:admin.dashboard')->name('dashboard');
    Route::resource('users', Admin\UserController::class)->except(['show', 'destroy'])->middleware('perm:admin.users');
    Route::resource('groups', Admin\GroupController::class)->except(['show'])->middleware('perm:admin.groups');

    Route::get('activity', [Admin\ActivityController::class, 'index'])->middleware('perm:admin.activity')->name('activity.index');

    Route::middleware('perm:admin.trash')->group(function () {
        Route::get('trash', [Admin\TrashController::class, 'index'])->name('trash.index');
        Route::delete('trash', [Admin\TrashController::class, 'empty'])->name('trash.empty');
        Route::post('trash/{type}/{id}/restore', [Admin\TrashController::class, 'restore'])
            ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('trash.restore');
        Route::delete('trash/{type}/{id}', [Admin\TrashController::class, 'destroy'])
            ->whereIn('type', ['folder', 'file'])->whereNumber('id')->name('trash.destroy');
    });

    Route::middleware('perm:admin.settings')->group(function () {
        Route::get('settings', [Admin\SettingController::class, 'edit'])->name('settings.edit');
        Route::put('settings', [Admin\SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('perm:admin.icons')->group(function () {
        Route::get('icons', [Admin\IconManageController::class, 'index'])->name('icons.index');
        Route::put('icons/{icon}', [Admin\IconManageController::class, 'update'])->name('icons.update');
        Route::delete('icons/{icon}', [Admin\IconManageController::class, 'destroy'])->name('icons.destroy');
    });

    Route::middleware('perm:admin.languages')->group(function () {
        Route::get('languages', [Admin\LanguageController::class, 'index'])->name('languages.index');
        Route::post('languages', [Admin\LanguageController::class, 'store'])->name('languages.store');
        Route::patch('languages/{language}', [Admin\LanguageController::class, 'update'])->name('languages.update');
        Route::post('languages/{language}/default', [Admin\LanguageController::class, 'setDefault'])->name('languages.default');
        Route::delete('languages/{language}', [Admin\LanguageController::class, 'destroy'])->name('languages.destroy');

        Route::get('translations', [Admin\TranslationController::class, 'index'])->name('translations.index');
        Route::post('translations', [Admin\TranslationController::class, 'update'])->name('translations.update');
        Route::get('translations/export/{code}', [Admin\TranslationController::class, 'export'])->name('translations.export');
        Route::post('translations/import/{code}', [Admin\TranslationController::class, 'import'])->name('translations.import');
    });
});

Route::middleware(['auth', 'active', 'super'])->prefix('admin')->name('admin.')->group(function () {
    Route::delete('users/{user}', [Admin\UserController::class, 'destroy'])->name('users.destroy');
    Route::post('users/{user}/impersonate', [ImpersonationController::class, 'start'])->name('users.impersonate');
});
