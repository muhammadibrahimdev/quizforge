<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuestionController;
use App\Http\Controllers\JoinController;
use App\Http\Controllers\AttemptController;
use App\Http\Controllers\ResultController;
use App\Http\Controllers\AiQuizController;



// Student side (no login)
Route::get('join', [JoinController::class, 'code'])->name('join.code');
Route::post('join', [JoinController::class, 'goToCode'])->name('join.goto');
Route::get('join/{code}', [JoinController::class, 'show'])->name('join.show');
Route::post('join/{code}', [JoinController::class, 'store'])->middleware('throttle:120,1')->name('join.store');

Route::get('attempt/{attempt:token}/lobby', [JoinController::class, 'lobby'])->name('attempt.lobby');
Route::get('attempt/{attempt:token}/status', [JoinController::class, 'status'])->name('attempt.status');
// temporary until the quiz screen step
Route::get('attempt/{attempt:token}/quiz', [AttemptController::class, 'show'])->name('attempt.quiz');
Route::post('attempt/{attempt:token}/answer', [AttemptController::class, 'answer'])->middleware('throttle:300,1')->name('attempt.answer');
Route::post('attempt/{attempt:token}/leave', [AttemptController::class, 'leave'])->name('attempt.leave');
Route::get('attempt/{attempt:token}/finished', [AttemptController::class, 'finished'])->name('attempt.finished');
Route::post('attempt/{attempt:token}/away', [AttemptController::class, 'away'])->name('attempt.away');
Route::post('attempt/{attempt:token}/back', [AttemptController::class, 'back'])->name('attempt.back');
Route::post('attempt/{attempt:token}/ping', [AttemptController::class, 'ping'])->name('attempt.ping');

// Teacher side, add inside your existing auth group
Route::post('quizzes/{quiz}/start', [QuizController::class, 'start'])->middleware('auth')->name('quizzes.start');
Route::post('quizzes/{quiz}/reset', [QuizController::class, 'reset'])->middleware('auth')->name('quizzes.reset');
Route::get('quizzes/{quiz}/results', [ResultController::class, 'index'])->middleware('auth')->name('quizzes.results');
Route::post('quizzes/{quiz}/generate', [AiQuizController::class, 'store'])
    ->middleware(['auth', 'throttle:6,1'])
    ->name('quizzes.generate');
Route::post('quizzes/{quiz}/grade-pending', [ResultController::class, 'grade'])
    ->middleware(['auth', 'throttle:3,1'])
    ->name('quizzes.grade');
Route::get('quizzes/{quiz}/live', [ResultController::class, 'live'])->middleware('auth')->name('quizzes.live');
Route::get('quizzes/{quiz}/export', [ResultController::class, 'export'])->middleware('auth')->name('quizzes.export');
Route::post('quizzes/{quiz}/end', [QuizController::class, 'end'])->middleware('auth')->name('quizzes.end');


Route::post('answers/{answer}/override', [ResultController::class, 'override'])->middleware('auth')->name('answers.override');


Route::get('results/{attempt}', [ResultController::class, 'show'])->middleware('auth')->name('results.show');


Route::resource('quizzes.questions', QuestionController::class)
    ->only(['create', 'store', 'edit', 'update', 'destroy'])
    ->shallow()
    ->middleware('auth');

Route::resource('quizzes', QuizController::class)->middleware('auth');



Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', \App\Http\Controllers\DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');



Route::post('quizzes/{quiz}/results/publish', [ResultController::class, 'publish'])->middleware('auth')->name('quizzes.results.publish');
Route::post('quizzes/{quiz}/results/hide', [ResultController::class, 'hide'])->middleware('auth')->name('quizzes.results.hide');
Route::get('attempt/{attempt:token}/result-status', [AttemptController::class, 'resultStatus'])->name('attempt.result-status');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
    Route::post('quizzes/{quiz}/publish', [QuizController::class, 'publish'])->name('quizzes.publish');
    Route::post('quizzes/{quiz}/unpublish', [QuizController::class, 'unpublish'])->name('quizzes.unpublish');

});

require __DIR__ . '/auth.php';
