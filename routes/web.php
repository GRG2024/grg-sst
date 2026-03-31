<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AlertController;
use App\Http\Controllers\Admin\ConnectorController;
use App\Http\Controllers\Admin\ConnectorHealthController;
use App\Http\Controllers\Admin\EventLogController;
use App\Http\Controllers\Admin\EmailTemplateController;
use App\Http\Controllers\Admin\GA4SetupController;
use App\Http\Controllers\Admin\SiteController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CookieSyncController;
use App\Http\Controllers\ScriptProxyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.sites.index');
});

// Cookie Sync (ITP bypass) — public endpoint, no auth
Route::get('c/sync', [CookieSyncController::class, 'sync'])->name('cookie.sync');

// Script Proxy (CDN bypass) — public endpoint, no auth
Route::get('p/{script}', [ScriptProxyController::class, 'proxy'])->name('script.proxy')
    ->where('script', '[a-zA-Z0-9\-\.]+');

// Auth
Route::get('login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('login', [LoginController::class, 'login']);
Route::post('logout', [LoginController::class, 'logout'])->name('logout');

Route::prefix('admin')->name('admin.')->middleware(['auth', 'site.access'])->group(function () {
    // Sites
    Route::get('sites', [SiteController::class, 'index'])->name('sites.index');
    Route::get('sites/create', [SiteController::class, 'create'])->name('sites.create')->middleware('role:super_admin,reseller');
    Route::post('sites', [SiteController::class, 'store'])->middleware('role:super_admin,reseller')->name('sites.store');
    Route::get('sites/{site}/edit', [SiteController::class, 'edit'])->name('sites.edit')->middleware('role:super_admin,reseller');
    Route::put('sites/{site}', [SiteController::class, 'update'])->middleware('role:super_admin,reseller')->name('sites.update');
    Route::patch('sites/{site}/toggle', [SiteController::class, 'toggle'])->middleware('role:super_admin')->name('sites.toggle');
    Route::post('sites/{site}/select', [SiteController::class, 'select'])->name('sites.select');
    Route::post('sites/{site}/send-instructions', [SiteController::class, 'sendInstructions'])->middleware('role:super_admin,reseller')->name('sites.send-instructions');

    // Analytics
    Route::get('analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('analytics/data', [AnalyticsController::class, 'data'])->name('analytics.data');

    // Connectors (scoped to selected site)
    Route::get('connectors', [ConnectorController::class, 'index'])->name('connectors.index');
    Route::get('connectors/create', [ConnectorController::class, 'create'])->name('connectors.create')->middleware('role:super_admin,reseller');
    Route::post('connectors', [ConnectorController::class, 'store'])->middleware('role:super_admin,reseller')->name('connectors.store');
    Route::get('connectors/{connector}/edit', [ConnectorController::class, 'edit'])->name('connectors.edit')->middleware('role:super_admin,reseller');
    Route::put('connectors/{connector}', [ConnectorController::class, 'update'])->middleware('role:super_admin,reseller')->name('connectors.update');
    Route::patch('connectors/{connector}/toggle', [ConnectorController::class, 'toggle'])->middleware('role:super_admin,reseller')->name('connectors.toggle');

    // GA4 Auto-Setup (OAuth2 flow)
    Route::get('connectors/ga4-setup', [GA4SetupController::class, 'start'])->middleware('role:super_admin,reseller')->name('connectors.ga4-setup');
    Route::get('connectors/ga4-setup/callback', [GA4SetupController::class, 'callback'])->middleware('role:super_admin,reseller')->name('connectors.ga4-setup.callback');
    Route::post('connectors/ga4-setup/complete', [GA4SetupController::class, 'complete'])->middleware('role:super_admin,reseller')->name('connectors.ga4-setup.complete');

    // Events (scoped to selected site)
    Route::get('events', [EventLogController::class, 'index'])->name('events.index');

    // Connector Health
    Route::get('health', [ConnectorHealthController::class, 'index'])->name('health.index');

    // Alerts
    Route::get('alerts', [AlertController::class, 'index'])->name('alerts.index');
    Route::patch('alerts/{alert}/read', [AlertController::class, 'markRead'])->name('alerts.mark-read');
    Route::patch('alerts/{alert}/resolve', [AlertController::class, 'resolve'])->name('alerts.resolve');
    Route::post('alerts/mark-all-read', [AlertController::class, 'markAllRead'])->name('alerts.mark-all-read');

    // Email Templates
    Route::get('email-templates', [EmailTemplateController::class, 'index'])->middleware('role:super_admin,reseller')->name('email-templates.index');
    Route::get('email-templates/{type}/edit', [EmailTemplateController::class, 'edit'])->middleware('role:super_admin,reseller')->name('email-templates.edit');
    Route::put('email-templates/{type}', [EmailTemplateController::class, 'update'])->middleware('role:super_admin,reseller')->name('email-templates.update');
    Route::delete('email-templates/{type}', [EmailTemplateController::class, 'reset'])->middleware('role:super_admin,reseller')->name('email-templates.reset');

    // Activity Log
    Route::get('activity', [ActivityLogController::class, 'index'])->name('activity.index');

    // User Management (super_admin only)
    Route::middleware('role:super_admin')->group(function () {
        Route::get('users', [UserController::class, 'index'])->name('users.index');
        Route::get('users/create', [UserController::class, 'create'])->name('users.create');
        Route::post('users', [UserController::class, 'store'])->name('users.store');
        Route::get('users/{user}/edit', [UserController::class, 'edit'])->name('users.edit');
        Route::put('users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });
});
