<?php

use Illuminate\Support\Facades\Route;
use Modules\CMS\Http\Controllers\Admin\PageTextController;

Route::middleware('can:content.manage')->prefix('page-text')->name('page-text.')->group(function () {
    Route::get('/', [PageTextController::class, 'index'])->name('index');
    Route::post('scan', [PageTextController::class, 'scan'])->name('scan');
    Route::put('{override}', [PageTextController::class, 'update'])->whereNumber('override')->name('update');
    Route::delete('{override}', [PageTextController::class, 'reset'])->whereNumber('override')->name('reset');
});
