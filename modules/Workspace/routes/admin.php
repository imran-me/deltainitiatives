<?php

use Illuminate\Support\Facades\Route;
use Modules\Workspace\Http\Controllers\BoardController;
use Modules\Workspace\Http\Controllers\MessageController;
use Modules\Workspace\Http\Controllers\NotificationController;
use Modules\Workspace\Http\Controllers\PostController;
use Modules\Workspace\Http\Controllers\TaskController;

// Notifications + push: every signed-in account.
Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
Route::post('notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
Route::get('notifications/{id}/open', [NotificationController::class, 'open'])->name('notifications.open');
Route::put('notifications/preferences', [NotificationController::class, 'preferences'])->name('notifications.preferences');
Route::post('push/subscribe', [NotificationController::class, 'subscribe'])->name('push.subscribe');
Route::post('push/unsubscribe', [NotificationController::class, 'unsubscribe'])->name('push.unsubscribe');
Route::post('push/test', [NotificationController::class, 'test'])->middleware('throttle:5,1')->name('push.test');

// Search and directory: any signed-in account (results are filtered by what the user may see).
Route::get('search', \Modules\Workspace\Http\Controllers\SearchController::class)->name('search');
Route::middleware('can:dashboard.view')->prefix('directory')->name('directory.')->group(function () {
    Route::get('/', [\Modules\Workspace\Http\Controllers\DirectoryController::class, 'index'])->name('index');
    Route::put('me', [\Modules\Workspace\Http\Controllers\DirectoryController::class, 'update'])->name('update');
    Route::get('{user}/photo', [\Modules\Workspace\Http\Controllers\DirectoryController::class, 'photo'])->whereNumber('user')->name('photo');
});

// Posts: write + submit.
Route::middleware('can:posts.create')->group(function () {
    Route::get('posts', [PostController::class, 'index'])->name('posts.index');
    Route::get('posts/create', [PostController::class, 'create'])->name('posts.create');
    Route::post('posts', [PostController::class, 'store'])->name('posts.store');
    Route::get('posts/{post}/edit', [PostController::class, 'edit'])->whereNumber('post')->name('posts.edit');
    Route::put('posts/{post}', [PostController::class, 'update'])->whereNumber('post')->name('posts.update');
    Route::post('posts/{post}/submit', [PostController::class, 'submit'])->whereNumber('post')->name('posts.submit');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->whereNumber('post')->name('posts.destroy');
});

// Posts: approval queue.
Route::middleware('can:posts.approve')->group(function () {
    Route::get('posts/approval-queue', [PostController::class, 'queue'])->name('posts.queue');
    Route::post('posts/{post}/approve', [PostController::class, 'approve'])->whereNumber('post')->name('posts.approve');
    Route::post('posts/{post}/reject', [PostController::class, 'reject'])->whereNumber('post')->name('posts.reject');
});

// Messaging.
Route::middleware('can:messages.use')->prefix('messages')->name('messages.')->group(function () {
    Route::get('/', [MessageController::class, 'index'])->name('index');
    Route::get('widget', [MessageController::class, 'widget'])->name('widget');
    Route::get('list', [MessageController::class, 'list'])->name('list');
    Route::post('channels', [MessageController::class, 'storeChannel'])->name('channels.store');
    Route::post('dm/{user}', [MessageController::class, 'direct'])->whereNumber('user')->name('dm');
    Route::get('c/{channel}', [MessageController::class, 'show'])->whereNumber('channel')->name('show');
    Route::get('c/{channel}/poll', [MessageController::class, 'poll'])->whereNumber('channel')->name('poll');
    Route::post('c/{channel}', [MessageController::class, 'store'])->whereNumber('channel')->name('store');
    Route::post('c/{channel}/members', [MessageController::class, 'addMembers'])->whereNumber('channel')->name('members.store');
    Route::put('c/{channel}', [\Modules\Workspace\Http\Controllers\ChannelController::class, 'update'])->whereNumber('channel')->name('channels.update');
    Route::delete('c/{channel}', [\Modules\Workspace\Http\Controllers\ChannelController::class, 'destroy'])->whereNumber('channel')->name('channels.destroy');
    Route::post('c/{channel}/pin', [\Modules\Workspace\Http\Controllers\ChannelController::class, 'pin'])->whereNumber('channel')->name('channels.pin');
    Route::delete('c/{channel}/members/{user}', [\Modules\Workspace\Http\Controllers\ChannelController::class, 'removeMember'])->whereNumber(['channel', 'user'])->name('members.destroy');
    Route::post('m/{message}/react', [MessageController::class, 'react'])->whereNumber('message')->name('react');
    Route::post('m/{message}/pin', [MessageController::class, 'pin'])->whereNumber('message')->name('pin');
    Route::post('m/{message}/forward', [MessageController::class, 'forward'])->whereNumber('message')->name('forward');
    Route::put('m/{message}', [MessageController::class, 'update'])->whereNumber('message')->name('update');
    Route::delete('m/{message}', [MessageController::class, 'destroy'])->whereNumber('message')->name('destroy');
    Route::get('m/{message}/attachment', [MessageController::class, 'attachment'])->whereNumber('message')->name('attachment');
});

// Group spaces (team = chat + board + members).
Route::middleware(['can:tasks.use', 'can:messages.use'])->prefix('spaces')->name('spaces.')->group(function () {
    Route::get('/', [\Modules\Workspace\Http\Controllers\SpaceController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Workspace\Http\Controllers\SpaceController::class, 'store'])->name('store');
    Route::get('{space}', [\Modules\Workspace\Http\Controllers\SpaceController::class, 'show'])->whereNumber('space')->name('show');
    Route::post('{space}/members', [\Modules\Workspace\Http\Controllers\SpaceController::class, 'addMember'])->whereNumber('space')->name('members.store');
    Route::delete('{space}/members/{user}', [\Modules\Workspace\Http\Controllers\SpaceController::class, 'removeMember'])->whereNumber('space')->whereNumber('user')->name('members.destroy');
});

// Task boards.
Route::middleware('can:tasks.use')->group(function () {
    Route::get('boards', [BoardController::class, 'index'])->name('boards.index');
    Route::get('boards/{board}', [BoardController::class, 'show'])->whereNumber('board')->name('boards.show');
    Route::get('my-tasks', [TaskController::class, 'mine'])->name('tasks.mine');
    Route::post('boards/{board}/tasks', [TaskController::class, 'store'])->whereNumber('board')->name('tasks.store');
    Route::post('tasks/move', [TaskController::class, 'move'])->name('tasks.move');
    Route::get('tasks/{task}', [TaskController::class, 'show'])->whereNumber('task')->name('tasks.show');
    Route::put('tasks/{task}', [TaskController::class, 'update'])->whereNumber('task')->name('tasks.update');
    Route::post('tasks/{task}/field', [TaskController::class, 'field'])->whereNumber('task')->name('tasks.field');
    Route::post('tasks/{task}/duplicate', [TaskController::class, 'duplicate'])->whereNumber('task')->name('tasks.duplicate');
    Route::delete('tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task')->name('tasks.destroy');
    Route::post('tasks/{task}/checklist', [TaskController::class, 'addChecklist'])->whereNumber('task')->name('tasks.checklist.store');
    Route::post('checklist/{item}/toggle', [TaskController::class, 'toggleChecklist'])->whereNumber('item')->name('tasks.checklist.toggle');
    Route::delete('checklist/{item}', [TaskController::class, 'destroyChecklist'])->whereNumber('item')->name('tasks.checklist.destroy');
    Route::post('tasks/{task}/comments', [TaskController::class, 'comment'])->whereNumber('task')->name('tasks.comments.store');
    Route::post('tasks/{task}/attachments', [TaskController::class, 'addAttachment'])->whereNumber('task')->name('tasks.attachments.store');
    Route::get('attachments/{attachment}', [TaskController::class, 'attachment'])->whereNumber('attachment')->name('tasks.attachments.show');
    Route::delete('attachments/{attachment}', [TaskController::class, 'destroyAttachment'])->whereNumber('attachment')->name('tasks.attachments.destroy');
});

Route::middleware('can:tasks.manage')->group(function () {
    Route::post('boards', [BoardController::class, 'store'])->name('boards.store');
    Route::put('boards/{board}', [BoardController::class, 'update'])->whereNumber('board')->name('boards.update');
    Route::post('boards/{board}/restore', [BoardController::class, 'restore'])->whereNumber('board')->name('boards.restore');
    Route::delete('boards/{board}', [BoardController::class, 'destroy'])->whereNumber('board')->name('boards.destroy');
    Route::post('boards/{board}/members', [BoardController::class, 'addMember'])->whereNumber('board')->name('boards.members.store');
    Route::delete('boards/{board}/members/{user}', [BoardController::class, 'removeMember'])->whereNumber(['board', 'user'])->name('boards.members.destroy');
    Route::post('boards/{board}/columns', [BoardController::class, 'storeColumn'])->whereNumber('board')->name('boards.columns.store');
    Route::put('columns/{column}', [BoardController::class, 'updateColumn'])->whereNumber('column')->name('columns.update');
    Route::post('columns/{column}/move', [BoardController::class, 'moveColumn'])->whereNumber('column')->name('columns.move');
    Route::delete('columns/{column}', [BoardController::class, 'destroyColumn'])->whereNumber('column')->name('columns.destroy');
});

// Meetings.
Route::middleware('can:meetings.use')->prefix('meetings')->name('meetings.')->group(function () {
    Route::get('/', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'index'])->name('index');
    Route::get('{meeting}', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'show'])->whereNumber('meeting')->name('show');
    Route::post('{meeting}/rsvp', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'rsvp'])->whereNumber('meeting')->name('rsvp');
    Route::post('{meeting}/documents', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'linkDocument'])->whereNumber('meeting')->name('documents.link');
    Route::middleware('can:meetings.manage')->group(function () {
        Route::get('create', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'create'])->name('create');
        Route::post('/', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'store'])->name('store');
        Route::get('{meeting}/edit', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'edit'])->whereNumber('meeting')->name('edit');
        Route::put('{meeting}', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'update'])->whereNumber('meeting')->name('update');
        Route::delete('{meeting}', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'destroy'])->whereNumber('meeting')->name('destroy');
        Route::put('{meeting}/minutes', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'minutes'])->whereNumber('meeting')->name('minutes');
        Route::post('{meeting}/actions', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'addAction'])->whereNumber('meeting')->name('actions.store');
        Route::post('actions/{action}/task', [\Modules\Workspace\Http\Controllers\MeetingController::class, 'actionToTask'])->whereNumber('action')->name('actions.task');
    });
});

// Resolutions and polls.
Route::prefix('polls')->name('polls.')->group(function () {
    Route::middleware('can:polls.manage')->group(function () {
        Route::get('create', [\Modules\Workspace\Http\Controllers\PollController::class, 'create'])->name('create');
        Route::post('/', [\Modules\Workspace\Http\Controllers\PollController::class, 'store'])->name('store');
        Route::post('{poll}/close', [\Modules\Workspace\Http\Controllers\PollController::class, 'close'])->whereNumber('poll')->name('close');
    });
    Route::get('/', [\Modules\Workspace\Http\Controllers\PollController::class, 'index'])->middleware('can:polls.vote')->name('index');
    Route::get('{poll}', [\Modules\Workspace\Http\Controllers\PollController::class, 'show'])->whereNumber('poll')->name('show');
    Route::post('{poll}/vote', [\Modules\Workspace\Http\Controllers\PollController::class, 'vote'])->middleware('can:polls.vote')->whereNumber('poll')->name('vote');
});

// Document library.
Route::middleware('can:documents.use')->prefix('documents')->name('documents.')->group(function () {
    Route::get('/', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'index'])->name('index');
    Route::post('/', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'store'])->name('store');
    Route::post('folders', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'storeFolder'])->middleware('can:documents.manage')->name('folders.store');
    Route::get('{document}', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'show'])->whereNumber('document')->name('show');
    Route::put('{document}', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'update'])->whereNumber('document')->name('update');
    Route::post('{document}/versions', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'newVersion'])->whereNumber('document')->name('versions.store');
    Route::post('{document}/unlink', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'unlink'])->whereNumber('document')->name('unlink');
    Route::get('versions/{version}/download', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'download'])->whereNumber('version')->name('download');
    Route::post('tasks/{task}', [\Modules\Workspace\Http\Controllers\DocumentController::class, 'linkTask'])->whereNumber('task')->name('tasks.link');
});
