<?php

use Illuminate\Support\Facades\Route;
use Modules\Publishing\Http\Controllers\ContentController;
use Modules\Publishing\Http\Controllers\FeedController;
use Modules\Publishing\Http\Controllers\PublicIdeaController;
use Modules\Publishing\Http\Controllers\ServicesController;

Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
Route::get('/bn/feed', [FeedController::class, 'indexBn'])->middleware('locale:bn')->name('bn.feed.index');
Route::get('/feed/latest', [FeedController::class, 'latest'])->name('feed.latest');
Route::post('/feed/{post}/react', [FeedController::class, 'react'])->whereNumber('post')->middleware('throttle:feed-reactions')->name('feed.react');
Route::post('/feed/{post}/comments', [FeedController::class, 'comment'])->whereNumber('post')->middleware('throttle:public-forms')->name('feed.comment');

Route::post('/services/proposal', [ServicesController::class, 'proposal'])->middleware('throttle:public-forms')->name('services.proposal');
Route::post('/services/expert-network/apply', [ServicesController::class, 'expert'])->middleware('throttle:public-forms')->name('services.expert');

// Admin-managed content
Route::get('/insights', [ContentController::class, 'insights'])->name('insights.index');
Route::get('/insights/feed.xml', [ContentController::class, 'atom'])->name('insights.feed');
Route::get('/insights/{article}', [ContentController::class, 'article'])->name('insights.show');
// WP4 ideas showcase. how-we-judge is registered before {idea}. Votes are kept in the DB but no longer collected or shown.
Route::get('/ideas', [PublicIdeaController::class, 'index'])->name('public-ideas.index');
Route::get('/ideas/how-we-judge', [PublicIdeaController::class, 'howWeJudge'])->name('ideas.how-we-judge');
Route::get('/ideas/{idea}', [PublicIdeaController::class, 'show'])->where('idea', '[A-Za-z0-9\-]+')->name('public-ideas.show');
Route::get('/people', [ContentController::class, 'people'])->name('people');
Route::get('/people/{person}', [ContentController::class, 'person'])->name('people.show');
Route::get('/partners', [\Modules\CMS\Http\Controllers\BuildController::class, 'partners'])->name('partners'); // WP6

Route::get('/gallery', [ContentController::class, 'gallery'])->name('gallery');
Route::get('/search', [ContentController::class, 'search'])->middleware('throttle:60,1')->name('search');
