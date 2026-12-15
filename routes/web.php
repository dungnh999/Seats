<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\{EventController,RegistrationController};
Route::middleware(\App\Http\Middleware\OrganizerGate::class)->group(function (): void {
    Route::get('/login',[\App\Http\Controllers\OrganizerSessionController::class,'create'])->name('login');
    Route::post('/login',[\App\Http\Controllers\OrganizerSessionController::class,'store'])->name('login.store');
    Route::post('/logout',[\App\Http\Controllers\OrganizerSessionController::class,'destroy'])->name('logout');
    Route::get('/',[EventController::class,'index'])->name('events.index');
    Route::get('/events/create',[EventController::class,'create'])->name('events.create');
    Route::post('/events',[EventController::class,'store'])->middleware('throttle:events')->name('events.store');
    Route::get('/organizer/events/{event}/edit',[EventController::class,'edit'])->whereNumber('event')->name('organizer.events.edit');
    Route::put('/organizer/events/{event}',[EventController::class,'update'])->whereNumber('event')->name('organizer.events.update');
    Route::get('/organizer/events/{event}',[EventController::class,'organizerShow'])->whereNumber('event')->name('organizer.events.show');
});
Route::get('/events/{event}',[EventController::class,'show'])->whereNumber('event')->name('events.show');
Route::post('/events/{event}/registrations',[RegistrationController::class,'store'])->whereNumber('event')->middleware('throttle:register')->name('registrations.store');
Route::get('/registrations/{token}',[RegistrationController::class,'show'])->middleware('throttle:manage')->name('registrations.show');
Route::post('/registrations/{token}/cancel',[RegistrationController::class,'cancel'])->middleware('throttle:cancel')->name('registrations.cancel');
