<?php

use App\Http\Controllers\AdminSetupController;
use App\Http\Controllers\AgentPresenceController;
use App\Http\Controllers\CallEntryController;
use App\Http\Controllers\CallEntryReportController;
use App\Http\Controllers\CaseActionController;
use App\Http\Controllers\CrmPasswordController;
use App\Http\Controllers\PendingCallsController;
use App\Http\Controllers\ProfileController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/dashboard', function (Request $request) {
    $user = $request->user();
    $allowed = $user->allowedMenus();

    if (in_array('entry', $allowed, true)) {
        return redirect()->route('crm.entry');
    }
    if (in_array('pending', $allowed, true)) {
        return redirect()->route('crm.pending');
    }
    if (in_array('admin', $allowed, true)) {
        return redirect()->route('crm.admin.users');
    }

    return view('crm.landing');
})->middleware(['auth', 'menu'])->name('dashboard');

Route::middleware(['auth', 'menu'])->prefix('crm')->name('crm.')->group(function () {
    // Presence & Password
    Route::post('/presence/toggle', [AgentPresenceController::class, 'toggle'])->name('presence.toggle');
    Route::post('/presence/heartbeat', [AgentPresenceController::class, 'heartbeat'])->name('presence.heartbeat');
    Route::post('/password', [CrmPasswordController::class, 'update'])->name('password.update');

    // Call Entry (menu: entry)
    Route::middleware('menu:entry')->group(function () {
        Route::get('/call-entry', [CallEntryController::class, 'index'])->name('entry');
        Route::get('/call-entry/lookup', [CallEntryController::class, 'lookup'])->name('entry.lookup');
        Route::post('/call-entry', [CallEntryController::class, 'store'])->name('entry.store');
    });

    // Pending Calls (menu: pending)
    Route::middleware('menu:pending')->group(function () {
        Route::get('/pending-calls', [PendingCallsController::class, 'index'])->name('pending');
        Route::get('/pending-calls/list', [PendingCallsController::class, 'list'])->name('pending.list');
    });

    // Call Entry Report (menu: report)
    Route::middleware('menu:report')->group(function () {
        Route::get('/call-entry-report', [CallEntryReportController::class, 'index'])->name('report');
        Route::get('/call-entry-report/data', [CallEntryReportController::class, 'data'])->name('report.data');
        Route::get('/call-entry-report/export', [CallEntryReportController::class, 'export'])->name('report.export');
    });

    // Case View & Actions
    Route::get('/cases/{crmCase}', [CaseActionController::class, 'show'])->name('cases.show');
    Route::post('/cases/{crmCase}/act', [CaseActionController::class, 'act'])->name('cases.act');
    Route::post('/cases/{crmCase}/ack-urgent', [CaseActionController::class, 'ackUrgent'])->name('cases.ack-urgent');

    // Administrative Setup (menu: admin)
    Route::middleware('menu:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/users', [AdminSetupController::class, 'users'])->name('users');
        Route::post('/users', [AdminSetupController::class, 'storeUser'])->name('users.store');
        Route::put('/users/{user}', [AdminSetupController::class, 'updateUser'])->name('users.update');
        Route::post('/users/{user}/reset-password', [AdminSetupController::class, 'resetUserPassword'])->name('users.reset-password');

        Route::get('/groups', [AdminSetupController::class, 'groups'])->name('groups');
        Route::post('/groups', [AdminSetupController::class, 'updateGroups'])->name('groups.update');
        Route::post('/groups/reset', [AdminSetupController::class, 'resetGroups'])->name('groups.reset');

        Route::get('/service-types', [AdminSetupController::class, 'serviceTypes'])->name('service-types');
        Route::post('/service-types', [AdminSetupController::class, 'storeServiceType'])->name('service-types.store');
        Route::put('/service-types/{serviceType}', [AdminSetupController::class, 'updateServiceType'])->name('service-types.update');

        Route::get('/reasons', [AdminSetupController::class, 'reasons'])->name('reasons');
        Route::post('/reasons', [AdminSetupController::class, 'storeReason'])->name('reasons.store');
        Route::put('/reasons/{callReason}', [AdminSetupController::class, 'updateReason'])->name('reasons.update');

        Route::get('/fcr-reasons', [AdminSetupController::class, 'fcrReasons'])->name('fcr-reasons');
        Route::post('/fcr-reasons', [AdminSetupController::class, 'storeFcrReason'])->name('fcr-reasons.store');
        Route::put('/fcr-reasons/{fcrDownReason}', [AdminSetupController::class, 'updateFcrReason'])->name('fcr-reasons.update');

        Route::get('/categories', [AdminSetupController::class, 'categories'])->name('categories');
        Route::post('/categories', [AdminSetupController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{callCategory}', [AdminSetupController::class, 'updateCategory'])->name('categories.update');

        Route::get('/sla-settings', [AdminSetupController::class, 'slaSettings'])->name('sla-settings');
        Route::post('/sla-settings', [AdminSetupController::class, 'updateSlaSettings'])->name('sla-settings.update');
    });
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
