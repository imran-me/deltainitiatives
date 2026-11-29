<?php

use Illuminate\Support\Facades\Route;
use Modules\Applications\Http\Controllers\TalentJoinController;
use Modules\Talent\Http\Controllers\TalentController;

// English (main) and Bangla (/bn). /talent/join is registered before /talent/{slug}.
$talent = function () {
    Route::get('/talent', [TalentController::class, 'index'])->name('talent.index');
    Route::get('/talent/join', [TalentJoinController::class, 'create'])->name('talent.join');
    Route::post('/talent/join', [TalentJoinController::class, 'store'])->middleware('throttle:public-forms')->name('talent.join.store');
    Route::get('/talent/{slug}', [TalentController::class, 'show'])->where('slug', '[a-z0-9\-]+')->name('talent.show');
};

$talent();
Route::prefix('bn')->middleware('locale:bn')->as('bn.')->group($talent);
