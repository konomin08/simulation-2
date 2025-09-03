<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\LoginController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('attendance.create')
        : redirect()->route('login');
})->name('index');

Route::middleware('auth')->group(function () {
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance.create');
    Route::get('/attendance/detail/{id}', [AttendanceController::class,'detail'])
    ->whereNumber('id')->name('attendance.detail');

    Route::post('/stamp_correction_request/submit', [\App\Http\Controllers\StampCorrectionRequestController::class,'submit'])
    ->name('stamp_correction_request.submit');

    Route::post('/attendance/clock-in',  [AttendanceController::class, 'clockIn'])->name('attendance.clock_in');
    Route::post('/attendance/clock-out', [AttendanceController::class, 'clockOut'])->name('attendance.clock_out');
    Route::post('/attendance/break-in',  [AttendanceController::class, 'breakIn'])->name('attendance.break_in');
    Route::post('/attendance/break-out', [AttendanceController::class, 'breakOut'])->name('attendance.break_out');

    Route::get('/attendance/list', [AttendanceController::class, 'list'])->name('attendance.list');
    Route::get('/stamp_correction_request/list', fn() => '申請一覧（仮）')->name('request.list');
});

Route::middleware('guest')->post('/register/submit', [RegisterController::class, 'store'])
    ->name('register.submit');
Route::middleware(['guest', 'throttle:login'])
    ->post('/login/submit', [LoginController::class, 'store'])
    ->name('login.submit');
