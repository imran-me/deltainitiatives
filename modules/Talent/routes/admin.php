<?php

use Illuminate\Support\Facades\Route;
use Modules\Talent\Http\Controllers\Admin\ConvertApplicationController;

// Prefixed /admin and named admin.* by the module loader.
Route::post('join-applications/{application}/convert-to-talent', ConvertApplicationController::class)
    ->middleware('can:inbox.manage')
    ->whereNumber('application')
    ->name('talent.convert');
