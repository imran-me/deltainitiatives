<?php

use Illuminate\Support\Facades\Route;
use Modules\Programmes\Http\Controllers\EventController;
use Modules\Programmes\Http\Controllers\EventRegistrationController;
use Modules\Programmes\Http\Controllers\HackathonController;

// /programmes and /events 301 to /hackathons (routes/web.php).
Route::get('/hackathons', [HackathonController::class, 'index'])->name('hackathons.index');
Route::get('/hackathons/{slug}', [HackathonController::class, 'show'])->where('slug', '[a-z0-9-]+')->name('hackathons.show');
Route::get('/events/{event:slug}', [EventController::class, 'show'])->name('events.show');
Route::post('/events/{event:slug}/register', [EventRegistrationController::class, 'store'])->middleware('throttle:public-forms')->name('events.register');
