<?php

use App\Http\Controllers\AdminSetupController;
use App\Http\Controllers\AgentPresenceController;
use App\Http\Controllers\BusCancelController;
use App\Http\Controllers\CallEntryController;
use App\Http\Controllers\CallEntryReportController;
use App\Http\Controllers\CaseActionController;
use App\Http\Controllers\CaseTrackController;
use App\Http\Controllers\CrmPasswordController;
use App\Http\Controllers\DailyCallReportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\PendingCallsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReviewController;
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

    if (in_array('live', $allowed, true)) {
        return redirect()->route('crm.live');
    }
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

    // Feedback Calls (menu: feedback)
    Route::middleware('menu:feedback')->group(function () {
        Route::get('/feedback-calls', [FeedbackController::class, 'index'])->name('feedback');
        Route::get('/feedback-calls/list', [FeedbackController::class, 'list'])->name('feedback.list');
        Route::post('/feedback-calls/assign', [FeedbackController::class, 'assign'])->name('feedback.assign');
    });

    // Assign Call (menu: assign)
    Route::middleware('menu:assign')->group(function () {
        Route::get('/assign-call', [FeedbackController::class, 'assignIndex'])->name('assign');
        Route::get('/assign-call/list', [FeedbackController::class, 'assignList'])->name('assign.list');
        Route::post('/assign-call/{crmCase}/reassign', [FeedbackController::class, 'reassign'])->name('assign.reassign');
    });

    // Review (menu: review)
    Route::middleware('menu:review')->group(function () {
        Route::get('/review', [ReviewController::class, 'index'])->name('review');
        Route::get('/review/list', [ReviewController::class, 'list'])->name('review.list');
        Route::post('/review/cases/{crmCase}', [ReviewController::class, 'decideCase'])->name('review.case');
        Route::post('/review/bus-cancel/{busCancelTicket}', [ReviewController::class, 'decideBusCancel'])->name('review.bc');
    });

    // Bus Cancel Update (menu: buscancel)
    Route::middleware('menu:buscancel')->group(function () {
        Route::get('/bus-cancel', [BusCancelController::class, 'index'])->name('buscancel');
        Route::get('/bus-cancel/list', [BusCancelController::class, 'list'])->name('buscancel.list');
        Route::post('/bus-cancel', [BusCancelController::class, 'store'])->name('buscancel.store');
        Route::post('/bus-cancel/{busCancelTicket}/start', [BusCancelController::class, 'start'])->name('buscancel.start');
    });

    // Assigned Bus Cancel (menu: bcassigned)
    Route::middleware('menu:bcassigned')->group(function () {
        Route::get('/assigned-bus-cancel', [BusCancelController::class, 'assignedIndex'])->name('bcassigned');
        Route::get('/assigned-bus-cancel/list', [BusCancelController::class, 'assignedList'])->name('bcassigned.list');
    });

    // Bus Cancel shared actions & report
    Route::get('/bus-cancel/{busCancelTicket}', [BusCancelController::class, 'show'])->name('buscancel.show');
    Route::post('/bus-cancel/{busCancelTicket}/act', [BusCancelController::class, 'act'])->name('buscancel.act');
    Route::post('/bus-cancel/{busCancelTicket}/reassign', [BusCancelController::class, 'reassign'])->name('buscancel.reassign');

    Route::middleware('menu:bcreport')->group(function () {
        Route::get('/bus-cancel-report', [BusCancelController::class, 'reportIndex'])->name('bcreport');
        Route::get('/bus-cancel-report/data', [BusCancelController::class, 'reportData'])->name('bcreport.data');
        Route::get('/bus-cancel-report/export', [BusCancelController::class, 'reportExport'])->name('bcreport.export');
    });

    // Notices & Campaigns (menu: notice)
    Route::middleware('menu:notice')->group(function () {
        Route::get('/notices', [NoticeController::class, 'index'])->name('notice');
        Route::get('/notices/list', [NoticeController::class, 'list'])->name('notice.list');
        Route::post('/notices', [NoticeController::class, 'store'])->name('notice.store');
        Route::put('/notices/{notice}', [NoticeController::class, 'update'])->name('notice.update');
        Route::delete('/notices/{notice}', [NoticeController::class, 'destroy'])->name('notice.destroy');
        Route::post('/notices/{notice}/acknowledge', [NoticeController::class, 'acknowledge'])->name('notice.ack');
        Route::get('/notices/{notice}/pending-users', [NoticeController::class, 'pendingUsers'])->name('notice.pending');
        Route::post('/notices/{notice}/remind', [NoticeController::class, 'remind'])->name('notice.remind');
    });

    // Call Entry Report (menu: report)
    Route::middleware('menu:report')->group(function () {
        Route::get('/call-entry-report', [CallEntryReportController::class, 'index'])->name('report');
        Route::get('/call-entry-report/data', [CallEntryReportController::class, 'data'])->name('report.data');
        Route::get('/call-entry-report/export', [CallEntryReportController::class, 'export'])->name('report.export');
    });

    // Agent Dashboard (menu: adash)
    Route::middleware('menu:adash')->group(function () {
        Route::get('/agent-dashboard', [DashboardController::class, 'agent'])->name('adash');
        Route::get('/agent-dashboard/data', [DashboardController::class, 'agentData'])->name('adash.data');
    });

    // Live Dashboard (menu: live - TL, Admin, Client)
    Route::middleware('menu:live')->group(function () {
        Route::get('/live-dashboard', [DashboardController::class, 'live'])->name('live');
        Route::get('/live-dashboard/data', [DashboardController::class, 'liveData'])->name('live.data');
        Route::get('/live-dashboard/export-3m', [DashboardController::class, 'exportThreeMonths'])->name('live.export-3m');
    });

    // Daily Call Center Report (menu: dcr)
    Route::middleware('menu:dcr')->group(function () {
        Route::get('/daily-call-report', [DailyCallReportController::class, 'index'])->name('dcr');
        Route::get('/daily-call-report/data', [DailyCallReportController::class, 'data'])->name('dcr.data');
        Route::post('/daily-call-report/upload', [DailyCallReportController::class, 'upload'])->name('dcr.upload');
        Route::get('/daily-call-report/sample', [DailyCallReportController::class, 'sample'])->name('dcr.sample');
        Route::get('/daily-call-report/export', [DailyCallReportController::class, 'export'])->name('dcr.export');
    });

    // Case Track View (menu: ctrack)
    Route::middleware('menu:ctrack')->group(function () {
        Route::get('/case-track', [CaseTrackController::class, 'index'])->name('ctrack');
        Route::get('/case-track/search', [CaseTrackController::class, 'search'])->name('ctrack.search');
        Route::get('/case-track/{type}/{id}/excel', [CaseTrackController::class, 'exportExcel'])->name('ctrack.excel');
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
