<?php

use App\Http\Controllers\ImportController;
use Illuminate\Support\Facades\Route;

Route::get('/', [ImportController::class, 'dashboard'])->name('dashboard');

Route::prefix('imports')->name('imports.')->group(function () {
    Route::get('/', [ImportController::class, 'index'])->name('index');

    Route::get('/cdr/create', [ImportController::class, 'createCdr'])->name('cdr.create');
    Route::post('/cdr', [ImportController::class, 'storeCdr'])->name('cdr.store');

    Route::get('/conf/create', [ImportController::class, 'createConf'])->name('conf.create');
    Route::post('/conf', [ImportController::class, 'storeConf'])->name('conf.store');

    Route::get('/{importBatch}/pdf', [ImportController::class, 'pdf'])->name('pdf');
    Route::get('/{importBatch}', [ImportController::class, 'show'])->name('show');
});
