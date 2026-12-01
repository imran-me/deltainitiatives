<?php

use Illuminate\Support\Facades\Route;
use Modules\Publishing\Http\Controllers\ContentController;
use Modules\Publishing\Http\Controllers\FeedCommentController;
use Modules\Publishing\Http\Controllers\FeedController;
use Modules\Publishing\Http\Controllers\FeedMemberController;
use Modules\Publishing\Http\Controllers\PublicIdeaController;
use Modules\Publishing\Http\Controllers\ServicesController;
use Modules\Publishing\Http\Middleware\FeedLocale;

Route::get('/feed', [FeedController::class, 'index'])->name('feed.index');
Route::get('/bn/feed', [FeedController::class, 'indexBn'])->middleware('locale:bn')->name('bn.feed.index');
Route::get('/feed/latest', [FeedController::class, 'latest'])->name('feed.latest');
Route::post('/feed/{post}/react', [FeedController::class, 'react'])->whereNumber('post')->middleware('throttle:feed-reactions')->name('feed.react');
Route::middleware(FeedLocale::class)->group(function () {
    Route::get('/feed/{post}/comments', [FeedCommentController::class, 'index'])->whereNumber('post')->middleware('throttle:120,1')->name('feed.comments');
    Route::post('/feed/{post}/comments', [FeedCommentController::class, 'guest'])->whereNumber('post')->middleware('throttle:public-forms')->name('feed.comment');
    Route::get('/feed/media/{media}', [FeedMemberController::class, 'media'])->whereNumber('media')->name('feed.media');
    Route::get('/feed/people/{user}/photo', [FeedMemberController::class, 'photo'])->whereNumber('user')->name('feed.photo');
    Route::get('/feed/sign-in', [FeedMemberController::class, 'signIn'])->name('feed.sign-in');
    Route::post('/feed/comments/{comment}/like', [FeedCommentController::class, 'like'])->whereNumber('comment')->middleware('throttle:feed-reactions')->name('feed.comments.like');

    // Members only: every action checks the account again (FeedViewer), so a deactivated account is a visitor here.
    Route::middleware('throttle:feed-members')->group(function () {
        Route::post('/feed/{post}/replies', [FeedCommentController::class, 'store'])->whereNumber('post')->name('feed.comments.store');
        Route::put('/feed/comments/{comment}', [FeedCommentController::class, 'update'])->whereNumber('comment')->name('feed.comments.update');
        Route::delete('/feed/comments/{comment}', [FeedCommentController::class, 'destroy'])->whereNumber('comment')->name('feed.comments.destroy');
        Route::delete('/feed/{post}', [FeedMemberController::class, 'destroy'])->whereNumber('post')->name('feed.destroy');
        Route::post('/feed/{post}/hide', [FeedMemberController::class, 'hide'])->whereNumber('post')->name('feed.hide');
        Route::post('/feed/profile', [FeedMemberController::class, 'profile'])->name('feed.profile');
    });
    Route::post('/feed/posts', [FeedMemberController::class, 'store'])->middleware('throttle:feed-posts')->name('feed.store');
    Route::post('/feed/uploads', [FeedMemberController::class, 'piece'])->middleware('throttle:feed-uploads')->name('feed.uploads');
    Route::delete('/feed/uploads', [FeedMemberController::class, 'discard'])->middleware('throttle:feed-uploads')->name('feed.uploads.discard');
});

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
