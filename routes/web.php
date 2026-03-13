<?php

use App\Http\Controllers\Admin\ConnectorController;
use App\Http\Controllers\Admin\EventLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('admin.connectors.index');
});

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('connectors', [ConnectorController::class, 'index'])->name('connectors.index');
    Route::get('connectors/create', [ConnectorController::class, 'create'])->name('connectors.create');
    Route::post('connectors', [ConnectorController::class, 'store'])->name('connectors.store');
    Route::get('connectors/{connector}/edit', [ConnectorController::class, 'edit'])->name('connectors.edit');
    Route::put('connectors/{connector}', [ConnectorController::class, 'update'])->name('connectors.update');
    Route::patch('connectors/{connector}/toggle', [ConnectorController::class, 'toggle'])->name('connectors.toggle');

    Route::get('events', [EventLogController::class, 'index'])->name('events.index');
});
