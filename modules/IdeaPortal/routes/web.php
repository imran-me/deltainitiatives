<?php

use Illuminate\Support\Facades\Route;
use Modules\IdeaPortal\Http\Controllers\IdeaSubmissionController;
use Modules\IdeaPortal\Http\Controllers\VerifyReceiptController;

// Submit an idea + receipt verification. English and Bangla (/bn) ship together (spec §5).
$portal = function () {
    Route::get('/submit-an-idea', [IdeaSubmissionController::class, 'create'])->name('ideas.create');
    Route::post('/submit-an-idea', [IdeaSubmissionController::class, 'store'])->middleware('throttle:idea-submissions')->name('ideas.store');
    Route::get('/submit-an-idea/received', [IdeaSubmissionController::class, 'received'])->name('ideas.received');

    // Public receipt check: Idea ID (+ optional fingerprint). Never reveals a private idea's content.
    Route::get('/verify', [VerifyReceiptController::class, 'show'])->name('ideas.verify');
    Route::post('/verify', [VerifyReceiptController::class, 'check'])->middleware('throttle:verify')->name('ideas.verify.check');
};

$portal();
Route::prefix('bn')->middleware('locale:bn')->as('bn.')->group($portal);
